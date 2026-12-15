<?php

namespace App\Support;

use App\Models\PengaturanAplikasi;
use App\Models\User;
use Illuminate\Contracts\View\View;

final class ExportMetadata
{
    /**
     * @return array{nama_perusahaan: string, alamat: string, email: string, telepon: string, website: string}
     */
    public static function company(): array
    {
        $saved = PengaturanAplikasi::getValue('company_information', []);

        return array_replace([
            'nama_perusahaan' => 'PT. Tinta Inspirasi Indonesia',
            'alamat' => '',
            'email' => '',
            'telepon' => '',
            'website' => '',
        ], is_array($saved) ? $saved : []);
    }

    /**
     * @param  array<string, string|null>  $filters
     */
    public static function filterSummary(array $filters): string
    {
        return collect($filters)
            ->filter(fn (?string $value) => $value !== null && $value !== '')
            ->map(fn (string $value, string $label) => "{$label}: {$value}")
            ->implode(' · ');
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public static function spreadsheet(
        User $user,
        string $title,
        string $subtitle,
        array $headers,
        iterable $rows,
        string $sheetName,
    ): string {
        $company = self::company();
        $metadata = array_filter([
            $company['nama_perusahaan'],
            $title,
            $subtitle,
            'Dicetak oleh '.$user->nama_tampil.' pada '.now()->locale('id')->translatedFormat('j F Y H.i'),
            implode(' · ', array_filter([
                $company['alamat'] ? 'Alamat: '.$company['alamat'] : null,
                $company['email'] ? 'Email: '.$company['email'] : null,
                $company['telepon'] ? 'Telepon: '.$company['telepon'] : null,
                $company['website'] ? 'Website: '.$company['website'] : null,
            ])),
        ], fn (?string $line) => $line !== null && $line !== '');

        return SimpleXlsx::build($headers, $rows, $sheetName, array_values($metadata));
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public static function printable(
        User $user,
        string $title,
        string $subtitle,
        array $headers,
        iterable $rows,
    ): View {
        return view('exports.table', [
            'title' => $title,
            'subtitle' => $subtitle,
            'headers' => $headers,
            'rows' => $rows,
            'printedBy' => $user->nama_tampil,
            'company' => self::company(),
            'logoUrl' => asset('images/logoPT.png'),
        ]);
    }
}
