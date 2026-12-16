@php
    $rp = fn ($n) => 'Rp'.number_format((float) $n, 0, ',', '.');
    $badge = [
        'draft' => ['Draft', 'bg-gray-100 text-gray-600'],
        'pending_approval' => ['Diproses (menunggu persetujuan)', 'bg-blue-50 text-blue-700'],
        'approved' => ['Disetujui', 'bg-indigo-50 text-indigo-700'],
        'rejected' => ['Ditolak', 'bg-red-50 text-red-700'],
        'paid' => ['Sudah dibayar', 'bg-green-50 text-green-700'],
    ];
    $e = $payroll->employee;
    $componentDetails = collect($payroll->component_details ?? []);
    $earnings = [['Gaji pokok', $payroll->gaji_pokok]];
    foreach ($componentDetails->where('category', 'earning') as $component) {
        $earnings[] = [$component['name'], $component['amount']];
    }
    $deductions = $componentDetails->where('category', 'deduction')
        ->map(fn ($component) => [$component['name'], $component['amount']])
        ->values()->all();
    if ($componentDetails->isEmpty()) {
        $deductions[] = ['Potongan cuti & absensi', $payroll->potongan_absensi];
    }
@endphp

<x-app-layout title="Slip Gaji">
    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Slip Gaji</h1>
        <p class="mt-0.5 text-xs text-gray-700">{{ $periodLabel }}</p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 print:hidden">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 print:hidden">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 print:hidden">{{ $errors->first() }}</div>
    @endif

    <article class="max-w-2xl rounded-2xl bg-white p-5 shadow-card sm:p-8" aria-label="Slip gaji {{ $periodLabel }}">
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 pb-5">
            <div>
                <p class="text-xs text-gray-500">PT. Tinta Inspirasi Indonesia</p>
                <h2 class="mt-1 text-lg font-semibold text-gray-900">{{ $e?->nama_lengkap ?? '-' }}</h2>
                <p class="text-xs text-gray-600">{{ $e?->nik }} · {{ $e?->jabatan ?? '-' }} · {{ $e?->department?->nama_departemen ?? '-' }}</p>
            </div>
            <span class="rounded-md px-3 py-1 text-[11px] font-medium {{ $badge[$payroll->status][1] }}">{{ $badge[$payroll->status][0] }}</span>
        </header>

        <div class="mt-5 grid gap-6 sm:grid-cols-2">
            <section aria-labelledby="earn">
                <h3 id="earn" class="text-xs font-semibold uppercase tracking-wide text-gray-500">Penerimaan</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    @foreach ($earnings as [$label, $value])
                        <div class="flex justify-between gap-4"><dt class="text-gray-700">{{ $label }}</dt><dd class="tabular-nums text-gray-900">{{ $rp($value) }}</dd></div>
                    @endforeach
                    <div class="flex justify-between gap-4 border-t border-gray-200 pt-2 font-medium"><dt>Gaji kotor</dt><dd class="tabular-nums">{{ $rp($payroll->gajiKotor()) }}</dd></div>
                </dl>
            </section>
            <section aria-labelledby="ded">
                <h3 id="ded" class="text-xs font-semibold uppercase tracking-wide text-gray-500">Potongan</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    @foreach ($deductions as [$label, $value])
                        <div class="flex justify-between gap-4"><dt class="text-gray-700">{{ $label }}</dt><dd class="tabular-nums text-gray-900">{{ $rp($value) }}</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>

        <div class="mt-6 flex items-center justify-between rounded-xl bg-cyan-50 px-5 py-4">
            <p class="text-sm font-medium text-gray-900">Gaji bersih</p>
            <p class="text-lg font-semibold tabular-nums text-gray-900">{{ $rp($payroll->gaji_bersih) }}</p>
        </div>

        <dl class="mt-5 grid gap-2 text-xs text-gray-600 sm:grid-cols-2">
            @if ($payroll->approved_at)
                <div><dt class="inline text-gray-400">Diproses oleh </dt><dd class="inline">{{ $payroll->approver?->nama_tampil ?? '-' }}, {{ $payroll->approved_at->locale('id')->translatedFormat('j M Y H:i') }}</dd></div>
            @endif
            @if ($payroll->tanggal_bayar)
                <div><dt class="inline text-gray-400">Tanggal bayar </dt><dd class="inline">{{ $payroll->tanggal_bayar->locale('id')->translatedFormat('j F Y') }}</dd></div>
            @endif
            @if ($e?->nama_bank && $e?->no_rekening)
                <div><dt class="inline text-gray-400">Rekening </dt><dd class="inline">{{ $e->nama_bank }} · {{ substr($e->no_rekening, 0, 2) }}••••{{ substr($e->no_rekening, -3) }}</dd></div>
            @endif
        </dl>

        <div class="mt-6 flex flex-wrap items-start gap-3 border-t border-gray-200 pt-5 print:hidden">
            <a href="{{ url()->previous() === url()->current() ? route('payroll.index') : route('payroll.index', ['periode' => sprintf('%04d-%02d', $payroll->tahun, $payroll->bulan)]) }}"
               class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm text-gray-900 hover:bg-gray-50">Kembali</a>

            @if ($claimable)
                <form method="POST" action="{{ route('payroll.claim', $payroll) }}" onsubmit="return confirm('Ajukan pengambilan gaji ke atasan?')">
                    @csrf
                    <button type="submit" class="rounded-lg bg-cyan-100 px-5 py-2.5 text-sm font-medium text-teal-700 hover:bg-cyan-200">Ambil Gaji</button>
                </form>
            @endif

            @if ($canApprove)
                <form method="POST" action="{{ route('payroll.approve', $payroll) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="rounded-lg bg-gradient-to-r from-cyan-500 to-indigo-700 px-5 py-2.5 text-sm font-medium text-white shadow-card hover:opacity-90">Setujui</button>
                </form>
            @endif

            @if ($canPay)
                <form method="POST" action="{{ route('payroll.pay', $payroll) }}" onsubmit="return confirm('Tandai gaji ini sebagai sudah dibayar?')">
                    @csrf @method('PATCH')
                    <button type="submit" class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700">Tandai dibayar</button>
                </form>
            @endif
        </div>

        @if ($canApprove)
            <form id="tolak" method="POST" action="{{ route('payroll.reject', $payroll) }}" class="mt-5 rounded-xl border border-red-100 bg-red-50/40 p-4 print:hidden">
                @csrf @method('PATCH')
                <label for="catatan" class="text-xs font-medium text-gray-900">Tolak pengajuan ini (alasan akan dikirim ke karyawan)</label>
                <textarea id="catatan" name="catatan" rows="2" maxlength="500" placeholder="Alasan penolakan (opsional)"
                          class="mt-2 w-full rounded-lg border border-gray-300 p-3 text-xs text-gray-700 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"></textarea>
                <button type="submit" class="mt-2 rounded-lg border border-red-300 bg-white px-5 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Tolak</button>
            </form>
        @endif
    </article>
</x-app-layout>
