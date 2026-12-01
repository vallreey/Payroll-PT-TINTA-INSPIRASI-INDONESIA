<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveSetting;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** SDD "Karyawan": membuat, mengubah, dan mengaktifkan/menonaktifkan karyawan beserta akun loginnya. */
class EmployeeService
{
    // Disk privat: scan KTP hanya dibuka lewat route yang memeriksa hak akses
    private const DISK = 'local';

    // Kolom tbl_karyawan yang boleh diisi dari form (kolom lain tidak pernah diambil dari request)
    private const FIELDS = [
        'nik', 'nama_lengkap', 'jabatan', 'id_departemen', 'id_atasan', 'tanggal_masuk', 'no_telepon', 'alamat',
        'jenis_kelamin', 'tanggal_lahir', 'status_kepegawaian', 'gaji_pokok', 'sisa_cuti', 'kuota_cuti_tahunan',
        'nama_bank', 'no_rekening', 'nama_pemilik_rekening',
    ];

    // Kolom NOT NULL yang bila kosong dibiarkan memakai nilai bawaan database
    private const NOT_NULL = ['gaji_pokok', 'sisa_cuti', 'status_kepegawaian'];

    /** Membuat akun login (langsung disetujui) dan data karyawan dalam satu transaksi. */
    public function create(User $actor, array $data, ?UploadedFile $ktp = null): Employee
    {
        $path = $ktp ? $this->storeKtp($ktp) : null;

        try {
            return DB::transaction(function () use ($actor, $data, $path) {
                $customRole = UserRole::query()->where('slug', $data['role'] ?? '')->where('is_builtin', false)->first();
                $role = $customRole ? 'karyawan' : ($data['role'] ?? 'karyawan');

                // Akun dibuat oleh pengelola, jadi tidak perlu antre persetujuan registrasi
                $user = User::create([
                    'username' => $data['username'] ?? null,
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => $role,
                    'id_role' => $customRole?->id_role,
                    'status' => 'aktif',
                    'status_persetujuan' => 'approved',
                    'approved_by' => $actor->id_pengguna,
                    'approved_at' => now(),
                ]);

                $annualQuota = $data['kuota_cuti_tahunan'] ?? LeaveSetting::current()->annualQuotaForRole($user->assignedRoleSlug());

                return Employee::create($this->attributes($data) + [
                    'id_pengguna' => $user->id_pengguna,
                    'dokumen_ktp' => $path,
                    'sisa_cuti' => $data['sisa_cuti'] ?? $annualQuota,
                    'tahun_kuota_cuti' => now()->year,
                ]);
            });
        } catch (Throwable $e) {
            // Gagal menyimpan: jangan tinggalkan file yatim
            $this->deleteFile($path);
            throw $e;
        }
    }

    /** Mengubah data karyawan; scan KTP lama dihapus hanya setelah data baru tersimpan. */
    public function update(Employee $employee, array $data, ?UploadedFile $ktp = null): Employee
    {
        $old = $employee->dokumen_ktp;
        $new = $ktp ? $this->storeKtp($ktp) : null;

        try {
            DB::transaction(function () use ($employee, $data, $new): void {
                $employee->update($this->attributes($data) + ($new ? ['dokumen_ktp' => $new] : []));

                if (array_key_exists('role', $data)) {
                    $customRole = UserRole::query()->where('slug', $data['role'])->where('is_builtin', false)->first();
                    $employee->user?->update([
                        'role' => $customRole ? 'karyawan' : $data['role'],
                        'id_role' => $customRole?->id_role,
                    ]);
                }
            });
        } catch (Throwable $e) {
            $this->deleteFile($new);
            throw $e;
        }

        if ($new) {
            $this->deleteFile($old);
        }

        return $employee->refresh();
    }

    /** Karyawan nonaktif juga tidak bisa login: status akun ikut diubah. */
    public function setStatus(Employee $employee, string $status): void
    {
        DB::transaction(function () use ($employee, $status) {
            $employee->update(['status' => $status]);
            $employee->user?->update(['status' => $status]);
        });
    }

    /** Hanya mengambil kolom yang diizinkan; kolom NOT NULL yang kosong tidak ikut diubah. */
    private function attributes(array $data): array
    {
        $attributes = [];

        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            if ($data[$field] === null && in_array($field, self::NOT_NULL, true)) {
                continue;
            }
            $attributes[$field] = $data[$field];
        }

        return $attributes;
    }

    private function storeKtp(UploadedFile $file): string
    {
        $path = $file->store('karyawan/ktp', self::DISK);

        if (! $path) {
            throw new \RuntimeException('Scan KTP gagal disimpan.');
        }

        return $path;
    }

    private function deleteFile(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
