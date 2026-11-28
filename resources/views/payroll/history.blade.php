@php
    $rp = fn ($n) => 'Rp'.number_format((float) $n, 0, ',', '.');
    $badge = [
        'draft' => ['Draft', 'bg-gray-100 text-gray-600'],
        'pending_approval' => ['Diproses', 'bg-blue-50 text-blue-700'],
        'approved' => ['Disetujui', 'bg-indigo-50 text-indigo-700'],
        'rejected' => ['Ditolak', 'bg-red-50 text-red-700'],
        'paid' => ['Selesai', 'bg-green-50 text-green-700'],
    ];
@endphp

<x-app-layout title="Riwayat Gaji">
    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Riwayat Gaji</h1>
        <p class="mt-0.5 text-xs text-gray-700">Seluruh periode gaji saya</p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6">
        <div class="overflow-x-auto rounded-xl border border-gray-100">
            <table class="w-full min-w-[520px] text-left text-sm">
                <thead>
                    <tr class="bg-slate-100 text-gray-900">
                        <th scope="col" class="rounded-tl-xl px-4 py-3 font-medium">Periode</th>
                        <th scope="col" class="px-4 py-3 font-medium">Gaji bersih</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="rounded-tr-xl px-4 py-3 text-center font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($rows as $p)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-900">{{ \App\Services\PayrollService::periodLabel($p->bulan, $p->tahun) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums text-gray-900">{{ $rp($p->gaji_bersih) }}</td>
                            <td class="px-4 py-3"><span class="inline-flex rounded-md px-3 py-1 text-[11px] font-medium {{ $badge[$p->status][1] }}">{{ $badge[$p->status][0] }}</span></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-3 text-xs">
                                    <a href="{{ route('payroll.show', $p) }}" class="text-blue-600 hover:underline">Lihat slip</a>
                                    @if ($claimable[$p->id_penggajian] ?? false)
                                        <form method="POST" action="{{ route('payroll.claim', $p) }}" onsubmit="return confirm('Ajukan pengambilan gaji ke atasan?')">
                                            @csrf
                                            <button type="submit" class="rounded-md bg-cyan-100 px-3 py-1.5 text-teal-700 hover:bg-cyan-200">Ambil Gaji</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-14 text-center text-sm text-gray-500">Belum ada riwayat gaji.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-6">{{ $rows->onEachSide(1)->links('components.pagination') }}</div>
    <p class="mt-4 text-center text-xs"><a href="{{ route('payroll.index') }}" class="text-blue-600 hover:underline">Kembali ke Penggajian</a></p>
</x-app-layout>
