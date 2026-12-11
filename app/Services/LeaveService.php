<?php

namespace App\Services;

use App\Exceptions\LeaveException;
use App\Models\Employee;
use App\Models\LeaveCategory;
use App\Models\LeaveRequest;
use App\Models\LeaveSetting;
use App\Models\LeaveType;
use App\Models\User;
use App\Support\WorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * SDD "LeaveService": pengajuan izin/cuti/sakit, pengecekan kuota, dan persetujuannya.
 * Menggantikan trigger trg_kurangi_cuti dan trg_notif_izin (lihat catatan di migrasi view).
 */
class LeaveService
{
    public const DISK = 'local';

    public function __construct(private ApprovalService $approvals, private NotificationService $notifications) {}

    /** Kode tampilan, mis. C-012 / I-004 / S-001. */
    public static function code(LeaveRequest $leave): string
    {
        $prefix = ['cuti' => 'C', 'izin' => 'I', 'sakit' => 'S'][$leave->jenis] ?? strtoupper(substr($leave->jenis, 0, 1));

        return $prefix.'-'.str_pad((string) $leave->id_izin, 3, '0', STR_PAD_LEFT);
    }

    public static function jenisLabel(LeaveRequest $leave): string
    {
        $leave->loadMissing('type');

        $typeLabel = $leave->type?->nama ?: ucfirst($leave->jenis);
        if ($leave->sub_jenis === null) {
            return $typeLabel;
        }

        return in_array($leave->jenis, ['cuti', 'izin', 'sakit'], true)
            ? $leave->sub_jenis
            : "{$typeLabel} - {$leave->sub_jenis}";
    }

    /** Sisa cuti yang masih bisa diajukan = sisa_cuti dikurangi pengajuan menunggu yang memotong kuota. */
    public function availableQuota(Employee $employee): int
    {
        $reserved = (int) LeaveRequest::query()
            ->where('id_karyawan', $employee->id_karyawan)
            ->where('status', 'pending')
            ->whereHas('category', fn ($query) => $query->where('potong_kuota', true))
            ->sum('total_hari');

        return max(0, (int) $employee->sisa_cuti - $reserved);
    }

    /**
     * @param  array{jenis: string, sub_jenis?: ?string, tanggal_mulai: string, tanggal_selesai: string, alasan: string}  $data
     */
    public function submit(Employee $employee, array $data, ?UploadedFile $document = null): LeaveRequest
    {
        $jenis = $data['jenis'];
        $subJenis = $data['sub_jenis'] ?? null;
        $type = LeaveType::query()->with('categories')
            ->where('kode', $jenis)
            ->where('aktif', true)
            ->first();
        if (! $type) {
            throw new LeaveException('Jenis pengajuan sudah tidak tersedia.');
        }

        $category = $type->categories->first(fn (LeaveCategory $item) => $item->aktif && $item->nama === $subJenis);
        if ($type->kategori_wajib && ! $category) {
            throw new LeaveException('Pilih kategori pengajuan yang tersedia.');
        }
        if ($subJenis !== null && ! $category) {
            throw new LeaveException('Kategori pengajuan sudah tidak tersedia.');
        }

        $settings = LeaveSetting::current();
        $from = CarbonImmutable::parse($data['tanggal_mulai'])->startOfDay();
        $to = CarbonImmutable::parse($data['tanggal_selesai'])->startOfDay();

        if ($to->lt($from)) {
            throw new LeaveException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }

        $earliest = CarbonImmutable::now()->startOfDay()->subDays($settings->batas_hari_mundur);
        if ($from->lt($earliest)) {
            throw new LeaveException('Tanggal mulai terlalu lampau. Pengajuan hanya bisa berlaku surut '
                .$settings->batas_hari_mundur.' hari.');
        }

        if ($from->diffInDays($to) + 1 > $settings->batas_rentang_hari) {
            throw new LeaveException('Rentang pengajuan terlalu panjang.');
        }

        $totalHari = WorkCalendar::workingDaysBetween($from, $to);
        if ($totalHari < 1) {
            throw new LeaveException('Rentang tanggal tidak mencakup hari kerja.');
        }

        if ($category?->wajib_dokumen_setelah_hari !== null && $document === null
            && $totalHari > $category->wajib_dokumen_setelah_hari) {
            throw new LeaveException($category->nama.' lebih dari '.$category->wajib_dokumen_setelah_hari.' hari wajib melampirkan dokumen.');
        }

        $path = $document?->store('izin-cuti/'.$from->format('Y/m'), self::DISK);

        try {
            return DB::transaction(function () use ($employee, $data, $jenis, $subJenis, $category, $from, $to, $totalHari, $path) {
                // Kunci baris karyawan agar dua pengajuan bersamaan tidak lolos pengecekan tumpang tindih/kuota.
                $locked = Employee::query()->whereKey($employee->getKey())->lockForUpdate()->firstOrFail();

                $overlap = LeaveRequest::query()
                    ->where('id_karyawan', $locked->id_karyawan)
                    ->whereIn('status', ['pending', 'approved'])
                    ->whereDate('tanggal_mulai', '<=', $to->toDateString())
                    ->whereDate('tanggal_selesai', '>=', $from->toDateString())
                    ->exists();
                if ($overlap) {
                    throw new LeaveException('Tanggal tersebut bertumpuk dengan pengajuan lain yang masih aktif.');
                }

                if ($category?->potong_kuota && $totalHari > $this->availableQuota($locked)) {
                    throw new LeaveException('Kuota cuti tidak cukup. Sisa kuota yang bisa diajukan: '.$this->availableQuota($locked).' hari.');
                }

                $leave = LeaveRequest::create([
                    'id_karyawan' => $locked->id_karyawan,
                    'jenis' => $jenis,
                    'sub_jenis' => $subJenis,
                    'id_kategori' => $category?->id_kategori,
                    'tanggal_mulai' => $from->toDateString(),
                    'tanggal_selesai' => $to->toDateString(),
                    'total_hari' => $totalHari,
                    'alasan' => $data['alasan'],
                    'dokumen' => $path,
                    'status' => 'pending',
                ]);

                $this->notifyApprovers($locked, $leave);

                return $leave;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk(self::DISK)->delete($path);
            }

            throw $e;
        }
    }

    public function canApprove(User $approver, LeaveRequest $leave): bool
    {
        $leave->loadMissing('employee');

        return $leave->status === 'pending'
            && $leave->employee !== null
            && $this->approvals->canApproveFor($approver, $leave->employee, 'leaves.approve');
    }

    public function approve(LeaveRequest $leave, User $approver, ?string $note = null): void
    {
        $this->decide($leave, $approver, 'approved', $note);
    }

    public function reject(LeaveRequest $leave, User $approver, string $note): void
    {
        if (trim($note) === '') {
            throw new LeaveException('Alasan penolakan wajib diisi.');
        }

        $this->decide($leave, $approver, 'rejected', $note);
    }

    private function decide(LeaveRequest $leave, User $approver, string $decision, ?string $note): void
    {
        $leave->loadMissing('employee.user');

        if (! $this->canApprove($approver, $leave)) {
            throw new LeaveException('Pengajuan ini tidak dapat Anda proses.');
        }

        DB::transaction(function () use ($leave, $approver, $decision, $note) {
            // Update bersyarat: jika dua penyetuju menekan bersamaan, hanya satu yang berhasil.
            $affected = LeaveRequest::query()
                ->whereKey($leave->getKey())
                ->where('status', 'pending')
                ->update([
                    'status' => $decision,
                    'approved_by' => $approver->id_pengguna,
                    'approved_at' => now(),
                    'catatan_approval' => $note !== null && trim($note) !== '' ? trim($note) : null,
                ]);

            if ($affected === 0) {
                throw new LeaveException('Pengajuan ini sudah diproses oleh penyetuju lain.');
            }

            $category = $leave->category ?? LeaveCategory::query()
                ->where('nama', $leave->sub_jenis)
                ->whereHas('type', fn ($query) => $query->where('kode', $leave->jenis))
                ->first();
            if ($decision === 'approved' && $category?->potong_kuota) {
                $employee = Employee::query()->whereKey($leave->id_karyawan)->lockForUpdate()->firstOrFail();

                if ((int) $employee->sisa_cuti < (int) $leave->total_hari) {
                    // Membatalkan seluruh transaksi, termasuk perubahan status di atas.
                    throw new LeaveException('Sisa cuti karyawan tidak cukup untuk menyetujui pengajuan ini.');
                }

                $employee->decrement('sisa_cuti', (int) $leave->total_hari);
            }
        });

        $leave->refresh();
        $this->notifyOwner($leave, $approver, $decision, $note);
    }

    private function notifyApprovers(Employee $employee, LeaveRequest $leave): void
    {
        $recipients = $this->approvals->approversFor($employee, 'leaves.approve')
            ->reject(fn (User $u) => $u->id_pengguna === $employee->id_pengguna);

        if ($recipients->isEmpty()) {
            return;
        }

        $label = self::jenisLabel($leave);
        $range = $this->rangeText($leave);

        $this->notifications->send(
            $recipients,
            'Pengajuan '.strtolower($label).' baru',
            "{$employee->nama_lengkap} mengajukan {$label} ({$range}). Menunggu persetujuan Anda.",
            $leave->jenis === 'cuti' ? 'cuti' : 'izin',
            route('leaves.index', [
                'tab' => 'terbaru',
                'date' => $leave->tanggal_mulai->toDateString(),
                'q' => $employee->nik,
            ], false),
        );
    }

    private function notifyOwner(LeaveRequest $leave, User $approver, string $decision, ?string $note): void
    {
        $owner = $leave->employee?->user;
        if (! $owner) {
            return;
        }

        $kata = $decision === 'approved' ? 'disetujui' : 'ditolak';
        $label = self::jenisLabel($leave);
        $message = "Pengajuan {$label} Anda ({$this->rangeText($leave)}) telah {$kata} oleh {$approver->nama_tampil}.";
        if ($note !== null && trim($note) !== '') {
            $message .= ' Catatan: '.trim($note);
        }

        $this->notifications->send(
            $owner,
            ucfirst($label).' '.$kata,
            $message,
            $leave->jenis === 'cuti' ? 'cuti' : 'izin',
            route('leaves.index', [
                'tab' => $decision === 'approved' ? 'disetujui' : 'ditolak',
                'date' => $leave->tanggal_mulai->toDateString(),
                'q' => $leave->employee->nik,
            ], false),
        );
    }

    private function rangeText(LeaveRequest $leave): string
    {
        $from = $leave->tanggal_mulai->locale('id')->translatedFormat('j M Y');
        $to = $leave->tanggal_selesai->locale('id')->translatedFormat('j M Y');

        return $leave->tanggal_mulai->isSameDay($leave->tanggal_selesai) ? $from : "{$from} - {$to}";
    }
}
