<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanAplikasi extends Model
{
    protected $table = 'tbl_pengaturan_aplikasi';

    protected $primaryKey = 'id_pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'array',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::where('kunci', $key)->first();

        return $setting?->nilai ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['kunci' => $key],
            ['nilai' => $value]
        );
    }
}
