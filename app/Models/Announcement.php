<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Announcement extends Model
{
    protected $table = 'tbl_pengumuman';

    protected $primaryKey = 'id_pengumuman';

    protected $fillable = [
        'judul',
        'isi',
        'target',
        'id_departemen',
        'dibuat_oleh',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh', 'id_pengguna');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'id_departemen', 'id_departemen');
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(
            Department::class,
            'tbl_pengumuman_departemen',
            'id_pengumuman',
            'id_departemen',
        );
    }

    public function audienceLabel(): string
    {
        if ($this->target === 'all') {
            return 'Semua karyawan';
        }

        $departmentNames = $this->departments->pluck('nama_departemen');
        if ($departmentNames->isEmpty() && $this->department) {
            $departmentNames->push($this->department->nama_departemen);
        }

        return $departmentNames->implode(', ') ?: 'Divisi';
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('announcements.manage')) {
            return $query;
        }

        $departmentId = $user->employee?->id_departemen;

        return $query->where(function (Builder $audience) use ($departmentId): void {
            $audience->where('target', 'all');

            if ($departmentId !== null) {
                $audience->orWhere(function (Builder $department) use ($departmentId): void {
                    $department->where('target', 'department')
                        ->where(function (Builder $matchingDepartments) use ($departmentId): void {
                            $matchingDepartments->whereHas('departments', fn (Builder $departments) => $departments
                                ->where('tbl_departemen.id_departemen', $departmentId))
                                ->orWhere('id_departemen', $departmentId);
                        });
                });
            }
        });
    }
}
