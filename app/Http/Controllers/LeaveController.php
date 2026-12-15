<?php

namespace App\Http\Controllers;

use App\Exceptions\LeaveException;
use App\Http\Requests\LeaveRejectRequest;
use App\Http\Requests\LeaveSubmitRequest;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveSetting;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\LeaveService;
use App\Support\ExportMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Izin & Cuti. Karyawan mengajukan; atasan/HRD/Direktur/Super Admin menyetujui atau menolak
 * (aturan siapa boleh: ApprovalService::canApproveFor). Lampiran disimpan privat.
 */
class LeaveController extends Controller
{
    private const TABS = ['terbaru' => 'pending', 'disetujui' => 'approved', 'ditolak' => 'rejected'];

    private const EXPORT_LIMIT = 5000;

    public function __construct(private LeaveService $leaves) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $this->filters($request);

        $rows = $this->query($user, $filters)->paginate(config('payroll.leave.per_page', 10))->withQueryString();

        $permissions = [];
        foreach ($rows as $leave) {
            $permissions[$leave->id_izin] = $this->leaves->canApprove($user, $leave);
        }

        return view('leaves.index', [
            'user' => $user,
            'isManager' => $user->hasPermission('leaves.approve'),
            'rows' => $rows,
            'canApprove' => $permissions,
            'filters' => $filters,
            'types' => LeaveType::query()->orderBy('nama')->get(['kode', 'nama']),
            'activeFilters' => collect([$filters['date'], $filters['jenis']])->filter()->count(),
            'canSubmit' => $user->employee !== null && $user->hasPermission('leaves.submit'),
            'canManageSettings' => $user->hasPermission('leaves.manage'),
        ]);
    }

    public function create(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_if($employee === null, 403);

        $types = LeaveType::query()->active()->with([
            'categories' => fn ($query) => $query->active()->orderBy('nama'),
        ])->orderBy('nama')->get();
        $settings = LeaveSetting::current();

        return view('leaves.create', [
            'employee' => $employee,
            'available' => $this->leaves->availableQuota($employee),
            'types' => $types,
            'subJenis' => $types->mapWithKeys(fn (LeaveType $type) => [$type->kode => $type->categories->pluck('nama')->all()])->all(),
            'minDate' => CarbonImmutable::now()->subDays($settings->batas_hari_mundur)->toDateString(),
            'documentMaxKb' => $settings->ukuran_dokumen_maks_kb,
        ]);
    }

    public function store(LeaveSubmitRequest $request): RedirectResponse
    {
        $employee = $request->user()->employee;

        try {
            $this->leaves->submit($employee, $request->safe()->except('dokumen'), $request->file('dokumen'));
        } catch (LeaveException $e) {
            return back()->withInput($request->except('dokumen'))->with('error', $e->getMessage());
        }

        return redirect()->route('leaves.index')->with('status', 'Pengajuan terkirim dan menunggu persetujuan.');
    }

    public function approve(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeDecision($user, $leave);

        $note = $request->validate(['catatan' => ['nullable', 'string', 'max:500']])['catatan'] ?? null;

        try {
            $this->leaves->approve($leave, $user, $note);
        } catch (LeaveException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Pengajuan disetujui.');
    }

    public function reject(LeaveRejectRequest $request, LeaveRequest $leave): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeDecision($user, $leave);

        try {
            $this->leaves->reject($leave, $user, $request->validated('catatan'));
        } catch (LeaveException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Pengajuan ditolak.');
    }

    /** Lampiran bersifat privat; hanya yang berhak melihat karyawan tersebut yang boleh membukanya. */
    public function document(Request $request, LeaveRequest $leave)
    {
        $this->authorizeView($request->user(), $leave);
        abort_if(! $leave->dokumen || ! Storage::disk(LeaveService::DISK)->exists($leave->dokumen), 404);

        return Storage::disk(LeaveService::DISK)->response($leave->dokumen, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportExcel(Request $request): Response
    {
        $filters = $this->filters($request);
        $rows = $this->exportRows($request->user(), $filters);
        $subtitle = ExportMetadata::filterSummary($this->exportFilters($filters));
        $binary = ExportMetadata::spreadsheet($request->user(), 'Rekap Izin & Cuti Karyawan', $subtitle, $this->exportHeaders(), $rows, 'Izin & Cuti');

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="izin-cuti-'.$filters['tab'].'-'.($filters['date']?->toDateString() ?? 'semua-tanggal').'.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Halaman siap cetak; pengguna memilih "Simpan sebagai PDF" di dialog cetak browser. */
    public function exportPrint(Request $request): View
    {
        $filters = $this->filters($request);

        return ExportMetadata::printable(
            $request->user(),
            'Rekap Izin & Cuti Karyawan',
            ExportMetadata::filterSummary($this->exportFilters($filters)),
            $this->exportHeaders(),
            $this->exportRows($request->user(), $filters),
        );
    }

    // ---------------------------------------------------------------------

    private function authorizeDecision(User $user, LeaveRequest $leave): void
    {
        abort_unless($user->hasPermission('leaves.approve'), 403);
        $this->authorizeView($user, $leave);
        $leave->loadMissing('employee');
        abort_unless($leave->employee && app(ApprovalService::class)->canApproveFor($user, $leave->employee, 'leaves.approve'), 403);
    }

    private function authorizeView(User $user, LeaveRequest $leave): void
    {
        $allowed = Employee::query()->visibleTo($user)->whereKey($leave->id_karyawan)->exists();
        abort_unless($allowed, 403);
    }

    /** @return array{tab: string, date: ?CarbonImmutable, jenis: ?string, q: string} */
    private function filters(Request $request): array
    {
        $tab = (string) $request->query('tab', 'terbaru');
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'terbaru';

        // Tanggal: pengajuan yang masa berlakunya mencakup tanggal ini. Kosong = semua tanggal.
        $date = null;
        $raw = (string) $request->query('date', '');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $date = CarbonImmutable::createFromFormat('Y-m-d', $raw)->startOfDay();
        }

        $jenis = $request->query('jenis');
        $jenis = is_string($jenis) && LeaveType::query()->where('kode', $jenis)->exists() ? $jenis : null;

        return [
            'tab' => $tab,
            'date' => $date,
            'jenis' => $jenis,
            'q' => Str::limit(trim((string) $request->query('q', '')), 100, ''),
        ];
    }

    private function query(User $user, array $filters): Builder
    {
        $query = LeaveRequest::query()
            ->with(['employee.user:id_pengguna,foto_profil', 'employee.department:id_departemen,nama_departemen', 'approver:id_pengguna,username,email', 'approver.employee:id_karyawan,id_pengguna,nama_lengkap', 'type'])
            ->whereIn('tbl_izin_cuti.id_karyawan', Employee::query()->visibleTo($user)->select('tbl_karyawan.id_karyawan'))
            ->where('tbl_izin_cuti.status', self::TABS[$filters['tab']]);

        if ($filters['date']) {
            $day = $filters['date']->toDateString();
            $query->whereDate('tbl_izin_cuti.tanggal_mulai', '<=', $day)->whereDate('tbl_izin_cuti.tanggal_selesai', '>=', $day);
        }
        if ($filters['jenis']) {
            $query->where('tbl_izin_cuti.jenis', $filters['jenis']);
        }
        if ($filters['q'] !== '') {
            $like = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->whereHas('employee', fn (Builder $q) => $q->where('nama_lengkap', 'like', $like)->orWhere('nik', 'like', $like));
        }

        return $query->orderByDesc('tbl_izin_cuti.created_at')->orderByDesc('tbl_izin_cuti.id_izin');
    }

    /** @return list<string> */
    private function exportHeaders(): array
    {
        return [
            'Kode', 'NIK', 'Nama', 'Divisi', 'Jenis', 'Tanggal pengajuan', 'Tanggal mulai', 'Tanggal selesai',
            'Total hari', 'Status', 'Alasan', 'Disetujui/ditolak oleh', 'Waktu persetujuan', 'Catatan persetujuan',
        ];
    }

    /** @return Collection<int, list<string|int|null>> */
    private function exportRows(User $user, array $filters)
    {
        $status = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

        return $this->query($user, $filters)->limit(self::EXPORT_LIMIT)->get()->map(fn (LeaveRequest $l) => [
            LeaveService::code($l),
            $l->employee?->nik,
            $l->employee?->nama_lengkap,
            $l->employee?->department?->nama_departemen,
            LeaveService::jenisLabel($l),
            $l->created_at?->format('d-m-Y'),
            $l->tanggal_mulai->format('d-m-Y'),
            $l->tanggal_selesai->format('d-m-Y'),
            $l->total_hari,
            $status[$l->status] ?? $l->status,
            $l->alasan,
            $l->approver?->nama_tampil,
            $l->approved_at?->format('d-m-Y H:i'),
            $l->catatan_approval,
        ]);
    }

    /** @return array<string, string|null> */
    private function exportFilters(array $filters): array
    {
        return [
            'Status' => ['terbaru' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'][$filters['tab']] ?? $filters['tab'],
            'Tanggal berlaku' => $filters['date']?->locale('id')->translatedFormat('j F Y') ?? 'Semua tanggal',
            'Jenis' => $filters['jenis']
                ? LeaveType::query()->where('kode', $filters['jenis'])->value('nama')
                : 'Semua jenis',
            'Pencarian' => $filters['q'] !== '' ? $filters['q'] : null,
        ];
    }
}
