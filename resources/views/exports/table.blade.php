{{-- Halaman cetak umum untuk "Export PDF": pengguna memilih "Simpan sebagai PDF" di dialog cetak --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #172033; margin: 20px; font-size: 11px; }
        .bar { margin-bottom: 18px; }
        button { min-height: 44px; padding: 10px 16px; border: 0; border-radius: 6px; background: #2563eb; color: #fff; cursor: pointer; }
        .company { display: flex; align-items: center; gap: 12px; padding-bottom: 12px; border-bottom: 2px solid #1d4ed8; }
        .company img { max-width: 90px; max-height: 56px; object-fit: contain; }
        .company-name { font-size: 14px; font-weight: 700; }
        .company-details, .meta { color: #4b5563; margin-top: 4px; }
        h1 { font-size: 18px; margin: 16px 0 4px; }
        .meta { margin-bottom: 5px; }
        .table-wrap { width: 100%; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        th { background: #e8eef8; color: #172554; font-weight: 700; }
        thead { display: table-header-group; }
        tfoot { display: table-footer-group; }
        tr { page-break-inside: avoid; }
        .total { color: #4b5563; margin-top: 10px; }
        @page { size: landscape; margin: 14mm 10mm; }
        @media print {
            body { margin: 0; font-size: 9px; }
            .bar { display: none; }
            th, td { padding: 4px; }
            th { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
        <span style="color:#555; margin-left:8px">Di dialog cetak, pilih tujuan "Simpan sebagai PDF".</span>
    </div>

    <header class="company">
        @if (!empty($logoUrl))
            <img src="{{ $logoUrl }}" alt="Logo perusahaan">
        @endif
        <div>
            <div class="company-name">{{ $company['nama_perusahaan'] ?? 'Perusahaan' }}</div>
            <div class="company-details">
                {{ collect([
                    $company['alamat'] ?? null,
                    $company['email'] ?? null,
                    $company['telepon'] ?? null,
                    $company['website'] ?? null,
                ])->filter()->implode(' · ') }}
            </div>
        </div>
    </header>

    <h1>{{ $title }}</h1>
    @if (!empty($subtitle))
        <p class="meta">{{ $subtitle }}</p>
    @endif
    <p class="meta">Dicetak oleh {{ $printedBy }} pada {{ now()->locale('id')->translatedFormat('j F Y H.i') }}</p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>@foreach ($row as $cell)<td>{{ $cell ?? '-' }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($headers) }}" style="text-align:center">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="total">Total {{ count($rows) }} baris.</p>
</body>
</html>
