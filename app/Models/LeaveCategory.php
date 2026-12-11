<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveCategory extends Model
{
    protected $table = 'tbl_kategori_izin_cuti';

    protected $primaryKey = 'id_kategori';

    protected $fillable = ['id_jenis', 'nama', 'potong_kuota', 'wajib_dokumen_setelah_hari', 'aktif'];

    protected function casts(): array
    {
        return [
            'potong_kuota' => 'boolean',
            'wajib_dokumen_setelah_hari' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'id_jenis', 'id_jenis');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
