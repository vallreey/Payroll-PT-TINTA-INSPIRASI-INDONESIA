<?php

namespace App\Support;

use App\Models\PengaturanAplikasi;

final class EmployeeDocumentTypes
{
    public const DEFAULTS = [
        'ktp' => ['label' => 'KTP', 'enabled' => true, 'max_mb' => 4],
        'lamaran' => ['label' => 'Lamaran Kerja', 'enabled' => true, 'max_mb' => 4],
        'jaminan_bpkb' => ['label' => 'Jaminan BPKB', 'enabled' => true, 'max_mb' => 4],
        'jaminan_ijazah' => ['label' => 'Jaminan Ijazah', 'enabled' => true, 'max_mb' => 4],
        'kk' => ['label' => 'Kartu Keluarga', 'enabled' => true, 'max_mb' => 4],
    ];

    /** @return array<string, array{label: string, enabled: bool, max_mb: int}> */
    public static function settings(): array
    {
        $stored = PengaturanAplikasi::getValue('employee_document_settings', []);
        $stored = is_array($stored) ? $stored : [];
        $types = self::DEFAULTS;

        foreach ($stored as $key => $setting) {
            if (! is_string($key)
                || ! preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $key)
                || (! array_key_exists($key, self::DEFAULTS) && self::isReservedKey($key))
                || ! is_array($setting)) {
                continue;
            }

            $default = $types[$key] ?? ['label' => '', 'enabled' => true, 'max_mb' => 4];
            $label = trim((string) ($setting['label'] ?? $default['label']));
            $types[$key] = [
                'label' => $label !== '' ? $label : ($default['label'] ?: $key),
                'enabled' => (bool) ($setting['enabled'] ?? $default['enabled']),
                'max_mb' => max(1, min(50, (int) ($setting['max_mb'] ?? $default['max_mb']))),
            ];
        }

        return $types;
    }

    public static function keyForLegacyLabel(string $label): ?string
    {
        foreach (self::DEFAULTS as $key => $setting) {
            if ($setting['label'] === $label || ($key === 'kk' && $label === 'Kartu Keluarga (KK)')) {
                return $key;
            }
        }

        return null;
    }

    public static function isReservedKey(string $key): bool
    {
        return in_array($key, [
            'nik', 'nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'no_telepon', 'alamat',
            'jabatan', 'id_departemen', 'id_atasan', 'tanggal_masuk', 'status_kepegawaian',
            'gaji_pokok', 'payroll_components', 'payroll_components_present', 'sisa_cuti',
            'kuota_cuti_tahunan', 'nama_bank', 'no_rekening', 'nama_pemilik_rekening',
            'email', 'password', 'role', 'dokumen_ktp',
        ], true);
    }
}
