<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    protected $table = 'tbl_jenis_izin_cuti';

    protected $primaryKey = 'id_jenis';

    protected $fillable = ['kode', 'nama', 'kategori_wajib', 'aktif'];

    protected function casts(): array
    {
        return [
            'kategori_wajib' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(LeaveCategory::class, 'id_jenis', 'id_jenis');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'jenis', 'kode');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
