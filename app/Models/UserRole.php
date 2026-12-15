<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserRole extends Model
{
    public const PERMISSION_GROUPS = [
        'Karyawan' => [
            'employees.view' => 'Melihat data karyawan',
            'employees.create' => 'Menambah karyawan',
            'employees.update' => 'Mengubah data karyawan',
            'employees.sensitive' => 'Melihat data sensitif karyawan',
        ],
        'Absensi' => [
            'attendance.view' => 'Melihat absensi',
            'attendance.approve' => 'Menyetujui atau menolak absensi',
        ],
        'Izin & cuti' => [
            'leaves.view' => 'Melihat pengajuan izin dan cuti',
            'leaves.submit' => 'Mengajukan izin dan cuti',
            'leaves.approve' => 'Menyetujui atau menolak pengajuan',
            'leaves.manage' => 'Mengelola pengaturan izin dan cuti',
        ],
        'Penggajian' => [
            'payroll.view' => 'Melihat data penggajian',
            'payroll.generate' => 'Membuat data penggajian',
            'payroll.approve' => 'Menyetujui atau menolak penggajian',
            'payroll.pay' => 'Menandai gaji sudah dibayar',
            'payroll.summary' => 'Melihat ringkasan gaji seluruh perusahaan',
            'payroll.claim' => 'Mengajukan pengambilan gaji',
        ],
        'Tracking lokasi' => [
            'tracking.view' => 'Melihat tracking lokasi',
            'tracking.manage' => 'Mengelola tracking lokasi',
        ],
        'Pengumuman' => [
            'announcements.manage' => 'Membuat pengumuman untuk karyawan',
        ],
    ];

    public const DATA_SCOPES = [
        'own' => 'Data sendiri',
        'direct_reports' => 'Diri sendiri dan bawahan langsung',
        'department' => 'Seluruh karyawan dalam divisi',
        'all' => 'Seluruh karyawan',
    ];

    protected $table = 'user_roles';

    protected $primaryKey = 'id_role';

    protected $fillable = [
        'nama_role',
        'slug',
        'permissions',
        'data_scope',
        'attendance_special',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_builtin' => 'boolean',
            'attendance_special' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public static function permissionKeys(): array
    {
        return collect(self::PERMISSION_GROUPS)
            ->flatMap(fn (array $permissions) => array_keys($permissions))
            ->values()
            ->all();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_role', 'id_role');
    }
}
