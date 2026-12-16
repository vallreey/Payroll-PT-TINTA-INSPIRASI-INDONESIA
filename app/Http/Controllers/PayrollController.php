<?php

namespace App\Http\Controllers;

use App\Exceptions\PayrollException;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use App\Services\PayrollService;
use App\Support\ExportMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penggajian. HRD/Super Admin membuat draft bulanan; karyawan mengajukan "Ambil Gaji";
 * atasan menyetujui; HRD/Super Admin menandai dibayar. Alur status: lihat PayrollService.
 */
class PayrollController extends Controller
{
    private const STATUS_FILTERS = ['draft', 'pending_approval', 'approved', 'rejected', 'paid'];

    public function __construct(private PayrollService $payroll) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        [$bulan, $tahun] = $this->period($request);
        $filters = $this->filters($request);

        $visible = Employee::query()->visibleTo($user)->select('tbl_karyawan.id_karyawan');

        $rows = Payroll::query()
            ->with(['employee.user:id_pengguna,foto_profil', 'employee.department:id_departemen,nama_departemen'])
            ->whereIn('tbl_penggajian.id_karyawan', $visible)
            ->where('bulan', $bulan)->where('tahun', $tahun)
            ->when($filters['division'], fn (Builder $q, int $d) => $q->whereHas('employee', fn (Builder $e) => $e->where('id_departemen', $d)))
            ->when($filters['status'], fn (Builder $q, string $s) => $q->where('tbl_penggajian.status', $s))
            ->when($filters['q'] !== '', function (Builder $q) use ($filters) {
                $like = '%'.addcslashes($filters['q'], '%_\\').'%';
                $q->whereHas('employee', fn (Builder $e) => $e->where('nama_lengkap', 'like', $like)->orWhere('nik', 'like', $like));
            })
            // Yang menunggu persetujuan tampil lebih dulu bagi penyetuju.
            ->when($user->hasPermission('payroll.approve'), fn (Builder $q) => $q->orderByRaw("CASE WHEN tbl_penggajian.status = 'pending_approval' THEN 0 ELSE 1 END"))
            ->orderBy('tbl_penggajian.id_penggajian')
            ->paginate(config('payroll.per_page', 10))
            ->withQueryString();

        $permissions = [];
        foreach ($rows as $row) {
            $permissions[$row->id_penggajian] = [
                'approve' => $this->payroll->canApprove($user, $row),
                'pay' => $this->payroll->canPay($user, $row),
            ];
        }

        $mine = $user->employee
            ? Payroll::query()->where('id_karyawan', $user->employee->id_karyawan)->where('bulan', $bulan)->where('tahun', $tahun)->first()
            : null;

        return view('payroll.index', [
            'user' => $user,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periodValue' => sprintf('%04d-%02d', $tahun, $bulan),
            'periodLabel' => PayrollService::periodLabel($bulan, $tahun),
            'rows' => $rows,
            'permissions' => $permissions,
            'filters' => $filters,
            'activeFilters' => collect([$filters['division'], $filters['status']])->filter()->count(),
            'departments' => $user->hasPermission('payroll.approve') ? Department::query()->orderBy('nama_departemen')->get(['id_departemen', 'nama_departemen']) : collect(),
            'summary' => $user->hasPermission('payroll.summary') ? $this->summary($bulan, $tahun) : null,
            'mine' => $mine,
            'mineClaimable' => $mine ? $this->payroll->isClaimable($mine) : false,
            'canGenerate' => $this->payroll->canManage($user),
            'activities' => $this->activities($visible),
        ]);
    }

    /** Riwayat gaji milik sendiri. */
    public function history(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_if($employee === null, 403);

        $rows = Payroll::query()->where('id_karyawan', $employee->id_karyawan)
            ->orderByDesc('tahun')->orderByDesc('bulan')->paginate(12);

        return view('payroll.history', [
            'rows' => $rows,
            'claimable' => $rows->getCollection()->mapWithKeys(fn (Payroll $p) => [$p->id_penggajian => $this->payroll->isClaimable($p)]),
        ]);
    }

    /** Slip gaji. */
    public function show(Request $request, Payroll $payroll): View
    {
        $this->authorizeView($request->user(), $payroll);
        $payroll->load(['employee.department', 'employee.user', 'approver.employee:id_karyawan,id_pengguna,nama_lengkap']);

        return view('payroll.show', [
            'payroll' => $payroll,
            'periodLabel' => PayrollService::periodLabel($payroll->bulan, $payroll->tahun),
            'canApprove' => $this->payroll->canApprove($request->user(), $payroll),
            'canPay' => $this->payroll->canPay($request->user(), $payroll),
            'claimable' => $payroll->employee?->id_pengguna === $request->user()->id_pengguna && $this->payroll->isClaimable($payroll),
        ]);
    }

    public function exportExcel(Request $request): Response|StreamedResponse
    {
        [$bulan, $tahun] = $this->period($request);
        $filters = $this->filters($request);
        [$headers, $rows] = $this->exportData($request->user(), $bulan, $tahun, $filters);
        $subtitle = ExportMetadata::filterSummary($this->exportFilters($filters, $bulan, $tahun));
        $binary = ExportMetadata::spreadsheet($request->user(), 'Laporan Penggajian', $subtitle, $headers, $rows, 'Penggajian');

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="penggajian-'.$tahun.'-'.str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function exportPrint(Request $request): View
    {
        [$bulan, $tahun] = $this->period($request);
        $filters = $this->filters($request);
        [$headers, $rows] = $this->exportData($request->user(), $bulan, $tahun, $filters);

        return ExportMetadata::printable(
            $request->user(),
            'Laporan Penggajian',
            ExportMetadata::filterSummary($this->exportFilters($filters, $bulan, $tahun)),
            $headers,
            $rows,
        );
    }

    public function generate(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->payroll->canManage($user), 403);

        $data = $request->validate(['periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']], [
            'periode.required' => 'Pilih periode penggajian.',
            'periode.regex' => 'Format periode tidak valid.',
        ]);
        [$tahun, $bulan] = array_map('intval', explode('-', $data['periode']));

        try {
            $r = $this->payroll->generate($bulan, $tahun, $user);
        } catch (PayrollException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = "Penggajian {$this->label($bulan, $tahun)}: {$r['created']} dibuat, {$r['updated']} diperbarui";
        if ($r['locked'] > 0) {
            $message .= ", {$r['locked']} dilewati karena sudah diajukan/diproses";
        }
        if ($r['no_salary'] > 0) {
            $message .= ", {$r['no_salary']} dilewati karena gaji pokok belum diisi";
        }

        return redirect()->route('payroll.index', ['periode' => $data['periode']])->with('status', $message.'.');
    }

    public function claim(Request $request, Payroll $payroll): RedirectResponse
    {
        // Hanya pemilik gaji; selain itu 403 (sama seperti akses data karyawan lain).
        $payroll->loadMissing('employee');
        abort_unless($payroll->employee?->id_pengguna === $request->user()->id_pengguna, 403);

        return $this->act(fn () => $this->payroll->claim($payroll, $request->user()), 'Pengajuan pengambilan gaji terkirim ke atasan.');
    }

    public function approve(Request $request, Payroll $payroll): RedirectResponse
    {
        $this->authorizeDecision($request->user(), $payroll);

        return $this->act(fn () => $this->payroll->approve($payroll, $request->user()), 'Penggajian disetujui.');
    }

    public function reject(Request $request, Payroll $payroll): RedirectResponse
    {
        $this->authorizeDecision($request->user(), $payroll);
        $note = $request->validate(['catatan' => ['nullable', 'string', 'max:500']])['catatan'] ?? null;

        return $this->act(fn () => $this->payroll->reject($payroll, $request->user(), $note), 'Penggajian ditolak.');
    }

    public function pay(Request $request, Payroll $payroll): RedirectResponse
    {
        $this->authorizeView($request->user(), $payroll);
        abort_unless($request->user()->hasPermission('payroll.pay'), 403);

        return $this->act(fn () => $this->payroll->markPaid($payroll, $request->user()), 'Gaji ditandai sudah dibayar.');
    }

    // ---------------------------------------------------------------------

    /** @return array{0: list<string>, 1: list<list<string|float|null>>} */
    private function exportData(User $user, int $bulan, int $tahun, array $filters): array
    {
        $visible = Employee::query()->visibleTo($user)->select('tbl_karyawan.id_karyawan');
        $statusLabels = ['draft' => 'Draft', 'pending_approval' => 'Diproses', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'paid' => 'Selesai'];

        $payrolls = Payroll::query()
            ->with([
                'employee.department:id_departemen,nama_departemen',
                'approver:id_pengguna,username,email',
                'approver.employee:id_karyawan,id_pengguna,nama_lengkap',
            ])
            ->whereIn('tbl_penggajian.id_karyawan', $visible)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->when($filters['division'], fn (Builder $q, int $d) => $q->whereHas('employee', fn (Builder $e) => $e->where('id_departemen', $d)))
            ->when($filters['status'], fn (Builder $q, string $status) => $q->where('tbl_penggajian.status', $status))
            ->when($filters['q'] !== '', function (Builder $q) use ($filters) {
                $like = '%'.addcslashes($filters['q'], '%_\\').'%';
                $q->whereHas('employee', fn (Builder $e) => $e
                    ->where('nama_lengkap', 'like', $like)
                    ->orWhere('nik', 'like', $like));
            })
            ->orderBy('tbl_penggajian.id_penggajian')
            ->get();

        $componentLabels = collect([
            'uang_makan' => ['Uang makan', 'earning'],
            'premi_kehadiran' => ['Premi kehadiran', 'earning'],
            'potongan_absensi' => ['Potongan cuti & absensi', 'deduction'],
            'potongan_keterlambatan' => ['Potongan keterlambatan', 'deduction'],
        ]);
        foreach ($payrolls as $payroll) {
            foreach ($payroll->component_details ?? [] as $component) {
                $key = $this->componentExportKey($component);
                $componentLabels[$key] ??= [$component['name'], $component['category']];
            }
        }
        foreach (PayrollService::settings()['components'] as $component) {
            $componentLabels[$component['key']] ??= [$component['name'], $component['category']];
        }
        $hasLegacyRows = $payrolls->contains(fn (Payroll $payroll) => empty($payroll->component_details));
        if ($hasLegacyRows) {
            $componentLabels['tunjangan_lama'] = ['Tunjangan (data lama)', 'earning'];
        }

        $headers = ['Periode', 'NIK', 'Nama', 'Divisi', 'Gaji Pokok'];
        foreach ($componentLabels as [$name, $category]) {
            $headers[] = $name.' ('.($category === 'deduction' ? 'Potongan' : 'Penerimaan').')';
        }
        array_push($headers, 'Gaji Bersih', 'Status', 'Tanggal pembayaran', 'Penyetuju', 'Waktu persetujuan');

        $rows = $payrolls->map(function (Payroll $payroll) use ($bulan, $tahun, $statusLabels, $componentLabels) {
            $details = collect($payroll->component_details ?? [])
                ->groupBy(fn (array $component) => $this->componentExportKey($component))
                ->map(fn ($components) => ['amount' => $components->sum('amount')]);
            $row = [
                PayrollService::periodLabel($bulan, $tahun),
                $payroll->employee?->nik,
                $payroll->employee?->nama_lengkap,
                $payroll->employee?->department?->nama_departemen,
                (float) $payroll->gaji_pokok,
            ];
            foreach ($componentLabels as $key => $_label) {
                $row[] = $key === 'tunjangan_lama' && $details->isEmpty()
                    ? (float) $payroll->tunjangan
                    : (float) ($details->get($key)['amount'] ?? 0);
            }
            array_push(
                $row,
                (float) $payroll->gaji_bersih,
                $statusLabels[$payroll->status] ?? $payroll->status,
                $payroll->tanggal_bayar?->format('d-m-Y'),
                $payroll->approver?->nama_tampil,
                $payroll->approved_at?->format('d-m-Y H:i'),
            );

            return $row;
        })->all();

        return [$headers, $rows];
    }

    private function componentExportKey(array $component): string
    {
        $key = (string) ($component['key'] ?? '');
        if (($component['source'] ?? null) !== 'employee') {
            return $key;
        }

        $identity = mb_strtolower(trim((string) ($component['name'] ?? ''))).'|'.($component['category'] ?? 'earning');

        return 'employee_special_'.substr(sha1($identity), 0, 20);
    }

    private function act(\Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (PayrollException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $success);
    }

    private function authorizeView(User $user, Payroll $payroll): void
    {
        abort_unless(Employee::query()->visibleTo($user)->whereKey($payroll->id_karyawan)->exists(), 403);
    }

    private function authorizeDecision(User $user, Payroll $payroll): void
    {
        abort_unless($user->hasPermission('payroll.approve'), 403);
        $this->authorizeView($user, $payroll);
    }

    private function label(int $bulan, int $tahun): string
    {
        return PayrollService::periodLabel($bulan, $tahun);
    }

    /** @return array{0: int, 1: int} [bulan, tahun]; parameter `periode=YYYY-MM`, bawaan bulan ini. */
    private function period(Request $request): array
    {
        $raw = (string) $request->query('periode', '');
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $raw, $m) && (int) $m[1] >= 2000 && (int) $m[1] <= 2100) {
            return [(int) $m[2], (int) $m[1]];
        }

        $now = CarbonImmutable::now();

        return [$now->month, $now->year];
    }

    /** @return array{division: ?int, status: ?string, q: string} */
    private function filters(Request $request): array
    {
        $division = (int) $request->query('division');
        $division = $division > 0 && Department::query()->whereKey($division)->exists() ? $division : null;

        $status = $request->query('status');
        $status = is_string($status) && in_array($status, self::STATUS_FILTERS, true) ? $status : null;

        return ['division' => $division, 'status' => $status, 'q' => Str::limit(trim((string) $request->query('q', '')), 100, '')];
    }

    /** @return array<string, string|null> */
    private function exportFilters(array $filters, int $bulan, int $tahun): array
    {
        $statuses = [
            'draft' => 'Draft',
            'pending_approval' => 'Menunggu persetujuan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'paid' => 'Dibayar',
        ];

        return [
            'Periode' => PayrollService::periodLabel($bulan, $tahun),
            'Divisi' => $filters['division']
                ? Department::query()->whereKey($filters['division'])->value('nama_departemen')
                : 'Semua divisi',
            'Status' => $filters['status'] ? ($statuses[$filters['status']] ?? $filters['status']) : 'Semua status',
            'Pencarian' => $filters['q'] !== '' ? $filters['q'] : null,
        ];
    }

    /**
     * Kartu ringkasan perusahaan untuk satu periode, dibandingkan dengan bulan sebelumnya.
     *
     * @return array{total: float, count: int, average: float, total_change: ?float, count_change: ?float, average_change: ?float, paid_percent: int, state: string}
     */
    private function summary(int $bulan, int $tahun): array
    {
        $stats = function (int $b, int $t): array {
            $q = Payroll::query()->where('bulan', $b)->where('tahun', $t);

            return [
                'total' => (float) (clone $q)->sum('gaji_bersih'),
                'count' => (clone $q)->count(),
                'paid' => (clone $q)->where('status', 'paid')->count(),
            ];
        };

        $now = $stats($bulan, $tahun);
        $prevDate = PayrollService::periodStart($bulan, $tahun)->subMonth();
        $prev = $stats($prevDate->month, $prevDate->year);

        $avg = $now['count'] > 0 ? $now['total'] / $now['count'] : 0.0;
        $prevAvg = $prev['count'] > 0 ? $prev['total'] / $prev['count'] : 0.0;
        $change = fn (float $a, float $b): ?float => $b > 0 ? round(($a - $b) / $b * 100, 1) : null;

        return [
            'total' => $now['total'],
            'count' => $now['count'],
            'average' => $avg,
            'total_change' => $change($now['total'], $prev['total']),
            'count_change' => $change((float) $now['count'], (float) $prev['count']),
            'average_change' => $change($avg, $prevAvg),
            'paid_percent' => $now['count'] > 0 ? (int) round($now['paid'] / $now['count'] * 100) : 0,
            'state' => $now['count'] === 0 ? 'Belum dibuat' : ($now['paid'] === $now['count'] ? 'Selesai' : 'Diproses'),
        ];
    }

    /**
     * "Aktivitas Baru": belum ada tabel log audit, jadi diturunkan dari perubahan terakhir di tbl_penggajian.
     *
     * @return list<array{text: string, at: CarbonImmutable}>
     */
    private function activities($visible): array
    {
        return Payroll::query()
            ->with(['employee:id_karyawan,nama_lengkap', 'approver.employee:id_karyawan,id_pengguna,nama_lengkap'])
            ->whereIn('id_karyawan', $visible)
            ->orderByDesc('updated_at')->orderByDesc('id_penggajian')
            ->limit(4)->get()
            ->map(function (Payroll $p) {
                $who = $p->employee?->nama_lengkap ?? '-';
                $period = PayrollService::periodLabel($p->bulan, $p->tahun);
                $by = $p->approver?->nama_tampil;

                return [
                    'text' => match ($p->status) {
                        'paid' => "Gaji {$who} periode {$period} telah dibayarkan",
                        'approved' => "Gaji {$who} periode {$period} disetujui".($by ? " oleh {$by}" : ''),
                        'rejected' => "Pengambilan gaji {$who} periode {$period} ditolak".($by ? " oleh {$by}" : ''),
                        'pending_approval' => "{$who} mengajukan pengambilan gaji periode {$period}",
                        default => "Data gaji {$who} periode {$period} dibuat/diperbarui",
                    },
                    'at' => CarbonImmutable::parse($p->updated_at),
                ];
            })->all();
    }
}
