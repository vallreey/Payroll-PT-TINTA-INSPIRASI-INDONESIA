<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveSetting extends Model
{
    protected $table = 'tbl_pengaturan_izin_cuti';

    protected $primaryKey = 'id_pengaturan';

    protected $fillable = [
        'kuota_tahunan_default',
        'kuota_berdasarkan_role',
        'batas_hari_mundur',
        'batas_rentang_hari',
        'ukuran_dokumen_maks_kb',
    ];

    protected function casts(): array
    {
        return [
            'kuota_tahunan_default' => 'integer',
            'kuota_berdasarkan_role' => 'array',
            'batas_hari_mundur' => 'integer',
            'batas_rentang_hari' => 'integer',
            'ukuran_dokumen_maks_kb' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrFail();
    }

    public function annualQuotaForRole(?string $role): int
    {
        return (int) ($this->kuota_berdasarkan_role[$role] ?? $this->kuota_tahunan_default);
    }
}
