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

    public static function getValue(string $key, array $default = []): array
    {
        return static::query()->where('kunci', $key)->value('nilai') ?? $default;
    }

    public static function setValue(string $key, array $value): void
    {
        static::query()->updateOrCreate(
            ['kunci' => $key],
            ['nilai' => $value]
        );
    }
}
