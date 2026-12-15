<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Tabel SDD: tbl_karyawan */
class Employee extends Model
{
    use HasFactory;

    // Jenis kepegawaian (nilai database => label di tampilan)
    public const STATUS_KEPEGAWAIAN = ['tetap' => 'Permanent', 'kontrak' => 'Contract', 'percobaan' => 'Probation'];

    // Jenis kelamin (nilai database => label di tampilan)
    public const GENDER = ['L' => 'Male', 'P' => 'Female'];

    protected $table = 'tbl_karyawan';

    protected $primaryKey = 'id_karyawan';

    protected $fillable = [
        'id_pengguna',
        'id_departemen',
        'id_atasan',
        'nik',
        'nama_lengkap',
        'jabatan',
        'tanggal_masuk',
        'no_telepon',
        'alamat',
        'jenis_kelamin',
        'tanggal_lahir',
        'status_kepegawaian',
        'gaji_pokok',
        'payroll_components',
        'sisa_cuti',
        'kuota_cuti_tahunan',
        'tahun_kuota_cuti',
        'status',
        'dokumen_ktp',
        'nama_bank',
        'no_rekening',
        'nama_pemilik_rekening',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'gaji_pokok' => 'decimal:2',
            'payroll_components' => 'array',
            'sisa_cuti' => 'integer',
            'kuota_cuti_tahunan' => 'integer',
            'tahun_kuota_cuti' => 'integer',
        ];
    }

    // ================= Relasi =================

    public function user()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'id_departemen', 'id_departemen');
    }

    // Atasan langsung (self-referencing)
    public function supervisor()
    {
        return $this->belongsTo(Employee::class, 'id_atasan', 'id_karyawan');
    }

    // Anak buah / karyawan yang disupervisi
    public function subordinates()
    {
        return $this->hasMany(Employee::class, 'id_atasan', 'id_karyawan');
    }

    public function supervisedDepartments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'tbl_departemen_supervisor', 'id_karyawan', 'id_departemen')
            ->withTimestamps();
    }

    public function wouldCreateSupervisorCycle(self $supervisor): bool
    {
        $visited = [];
        $cursor = $supervisor;

        while ($cursor) {
            $id = (int) $cursor->id_karyawan;
            if ($id === (int) $this->id_karyawan || isset($visited[$id])) {
                return true;
            }

            $visited[$id] = true;
            $cursor = $cursor->id_atasan
                ? self::query()->find($cursor->id_atasan)
                : null;
        }

        return false;
    }

    public function documents()
    {
        return $this->hasMany(EmployeeDocument::class, 'id_karyawan', 'id_karyawan');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'id_karyawan', 'id_karyawan');
    }

    public function locationTrackings()
    {
        return $this->hasMany(LocationTracking::class, 'id_karyawan', 'id_karyawan');
    }

    public function latestLocationTracking()
    {
        return $this->hasOne(LocationTracking::class, 'id_karyawan', 'id_karyawan')->latestOfMany('id_tracking');
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'id_karyawan', 'id_karyawan');
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class, 'id_karyawan', 'id_karyawan');
    }

    // ================= Scope =================

    /** Restrict employee records to the account's configured data scope. */
    public function scopeVisibleTo($query, User $user)
    {
        $scope = $user->dataScope();
        if ($scope === 'all') {
            return $query;
        }

        $employee = $user->employee;
        $ownId = $employee?->id_karyawan ?? 0;

        if ($scope === 'department') {
            $departmentIds = $employee?->supervisedDepartments()->pluck('tbl_departemen.id_departemen')->all() ?? [];
            if ($employee?->id_departemen !== null) {
                $departmentIds[] = $employee->id_departemen;
            }

            if ($departmentIds !== []) {
                return $query->whereIn('tbl_karyawan.id_departemen', array_unique($departmentIds));
            }
        }

        if ($scope === 'direct_reports') {
            return $query->where(fn ($q) => $q
                ->where('tbl_karyawan.id_atasan', $ownId)
                ->orWhere('tbl_karyawan.id_karyawan', $ownId));
        }

        return $query->where('tbl_karyawan.id_karyawan', $ownId);
    }

    // ================= Accessor =================

    // URL foto profil disajikan lewat Laravel agar tidak bergantung pada storage symlink server.
    protected function photoUrl(): Attribute
    {
        return Attribute::get(function () {
            $path = $this->user?->foto_profil;

            return $path
                ? route('employees.photo', ['employee' => $this->getKey()], false).'?v='.substr(hash('sha256', $path), 0, 12)
                : null;
        });
    }
}
