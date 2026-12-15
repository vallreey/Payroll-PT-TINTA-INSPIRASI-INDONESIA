<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Tabel SDD: tbl_pengguna */
class User extends Authenticatable
{
    use HasFactory;

    // Peran akun (nilai database => label di tampilan)
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'hrd' => 'HRD',
        'supervisor' => 'Supervisor',
        'direktur' => 'CEO/Direktur',
        'karyawan' => 'Karyawan',
    ];

    private const BUILTIN_ROLE_PERMISSIONS = [
        'hrd' => [
            'employees.view', 'employees.create', 'employees.update', 'employees.sensitive',
            'attendance.view', 'attendance.approve',
            'leaves.view', 'leaves.submit', 'leaves.approve', 'leaves.manage',
            'payroll.view', 'payroll.generate', 'payroll.approve', 'payroll.pay', 'payroll.summary', 'payroll.claim',
            'tracking.view', 'tracking.manage', 'announcements.manage',
        ],
        'supervisor' => [
            'employees.view', 'attendance.view', 'attendance.approve',
            'leaves.view', 'leaves.submit', 'leaves.approve',
            'payroll.view', 'payroll.approve', 'payroll.claim',
            'tracking.view', 'tracking.manage',
        ],
        'direktur' => [
            'employees.view', 'attendance.view', 'attendance.approve',
            'leaves.view', 'leaves.submit', 'leaves.approve',
            'payroll.view', 'payroll.approve', 'payroll.claim',
            'tracking.view', 'tracking.manage', 'announcements.manage',
        ],
        'karyawan' => [
            'attendance.view',
            'leaves.view', 'leaves.submit',
            'payroll.view', 'payroll.claim',
            'tracking.view',
        ],
    ];

    protected $table = 'tbl_pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $fillable = [
        'username',
        'email',
        'password',
        'role',
        'status',
        'status_persetujuan',
        'foto_profil',
        'approved_by',
        'approved_at',
        'id_role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'terakhir_aktif' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ================= Relasi =================

    public function employee()
    {
        return $this->hasOne(Employee::class, 'id_pengguna', 'id_pengguna');
    }

    public function customRole(): BelongsTo
    {
        return $this->belongsTo(UserRole::class, 'id_role', 'id_role');
    }

    public function builtinRole(): BelongsTo
    {
        return $this->belongsTo(UserRole::class, 'role', 'slug')->where('is_builtin', true);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by', 'id_pengguna');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'id_pengguna', 'id_pengguna');
    }

    // ================= Accessor =================

    // Nama lengkap ada di tbl_karyawan (SDD). Akun "Admin murni" tanpa data karyawan memakai username.
    protected function namaTampil(): Attribute
    {
        return Attribute::get(fn () => $this->employee?->nama_lengkap ?? $this->username ?? $this->email);
    }

    // Status gabungan untuk tampilan: menunggu | ditolak | aktif | nonaktif
    protected function displayStatus(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            $this->status_persetujuan === 'pending' => 'menunggu',
            $this->status_persetujuan === 'rejected' => 'ditolak',
            default => $this->status,
        });
    }

    // "Hari ini, 09.15" / "Kemarin, 09.15" / "22 Jun 2026, 09.15" / "Belum pernah"
    protected function terakhirAktifLabel(): Attribute
    {
        return Attribute::get(function () {
            $at = $this->terakhir_aktif;
            if (! $at) {
                return 'Belum pernah';
            }

            $time = $at->format('H.i');

            return match (true) {
                $at->isToday() => 'Hari ini, '.$time,
                $at->isYesterday() => 'Kemarin, '.$time,
                default => $at->locale('id')->translatedFormat('j M Y').', '.$time,
            };
        });
    }

    // ================= Helper Role =================

    public function isSuperAdmin(): bool
    {
        return $this->id_role === null && $this->role === 'super_admin';
    }

    public function isHrd(): bool
    {
        return $this->id_role === null && $this->role === 'hrd';
    }

    public function isSupervisor(): bool
    {
        return $this->id_role === null && $this->role === 'supervisor';
    }

    public function isDirektur(): bool
    {
        return $this->id_role === null && $this->role === 'direktur';
    }

    public function isKaryawan(): bool
    {
        return $this->id_role === null && $this->role === 'karyawan';
    }

    // Registrasi sudah disetujui Super Admin
    public function isApproved(): bool
    {
        return $this->status_persetujuan === 'approved';
    }

    // Akun tidak dinonaktifkan
    public function isActive(): bool
    {
        return $this->status === 'aktif';
    }

    // Atasan langsung dapat menyetujui meski role akunnya bukan role pengelola.
    public function isApprover(): bool
    {
        return $this->hasAnyPermission(['attendance.approve', 'leaves.approve', 'payroll.approve'])
            || $this->employee?->subordinates()->exists() === true;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            $permissions = $this->builtinRole?->permissions;

            return $permissions === null || in_array($permission, $permissions, true);
        }

        $managerPermissions = [
            'employees.view', 'attendance.approve', 'leaves.approve', 'payroll.approve', 'tracking.manage',
        ];
        if ($this->id_role === null && $this->role === 'karyawan' && in_array($permission, $managerPermissions, true)) {
            $hasSubordinates = $this->employee?->subordinates()->exists() === true;
            if (! $hasSubordinates) {
                return false;
            }

            $permissions = $this->builtinRole?->permissions;

            return $permissions === null || in_array($permission, $permissions, true);
        }

        if ($this->id_role !== null) {
            return in_array($permission, $this->customRole?->permissions ?? [], true);
        }

        return in_array(
            $permission,
            $this->builtinRole?->permissions ?? self::BUILTIN_ROLE_PERMISSIONS[$this->role] ?? [],
            true,
        );
    }

    /**
     * @param  list<string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function hasSpecialAttendance(): bool
    {
        $roleMatches = false;

        if ($this->id_role !== null) {
            $roleMatches = (bool) ($this->customRole?->attendance_special ?? false);
        } else {
            $roleMatches = (bool) ($this->builtinRole?->attendance_special ?? false);
        }

        if ($roleMatches) {
            return true;
        }

        $departmentIds = PengaturanAplikasi::getValue('attendance_special_department_ids', []);
        if (! is_array($departmentIds) || $departmentIds === []) {
            return false;
        }

        $employeeDepartmentId = $this->employee?->id_departemen;

        return $employeeDepartmentId !== null
            && in_array((int) $employeeDepartmentId, array_map('intval', $departmentIds), true);
    }

    public function hasSupervisorApprovalAccess(): bool
    {
        foreach ([
            ['attendance.view', 'attendance.approve'],
            ['leaves.view', 'leaves.approve'],
            ['payroll.view', 'payroll.approve'],
        ] as [$viewPermission, $approvalPermission]) {
            if ($this->hasPermission($viewPermission) && $this->hasPermission($approvalPermission)) {
                return true;
            }
        }

        return false;
    }

    public function dataScope(): string
    {
        if ($this->isSuperAdmin() || $this->builtinRole?->data_scope === 'all') {
            return 'all';
        }

        if ($this->id_role !== null && $this->customRole?->data_scope === 'all') {
            return 'all';
        }

        if ($this->employee?->supervisedDepartments()->exists()) {
            return 'department';
        }

        if ($this->id_role !== null) {
            return $this->customRole?->data_scope ?? 'own';
        }

        if ($this->builtinRole) {
            if ($this->role === 'karyawan' && $this->employee?->subordinates()->exists()) {
                return 'direct_reports';
            }

            return $this->builtinRole->data_scope;
        }

        if ($this->isHrd()) {
            return 'all';
        }

        if ($this->role === 'karyawan' && $this->employee?->subordinates()->exists()) {
            return 'direct_reports';
        }

        return in_array($this->role, ['supervisor', 'direktur'], true) ? 'direct_reports' : 'own';
    }

    public function assignedRoleSlug(): string
    {
        return $this->customRole?->slug ?? $this->role;
    }

    protected function roleLabel(): Attribute
    {
        return Attribute::get(fn () => $this->customRole?->nama_role ?? (self::ROLES[$this->role] ?? $this->role));
    }
}
