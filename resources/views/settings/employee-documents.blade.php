<x-app-layout title="Dokumen Karyawan">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Dokumen Karyawan</h1>
            <p class="mt-1 text-sm text-gray-500">Atur dokumen yang dapat diunggah beserta ukuran maksimum setiap berkas.</p>
        </div>
    </x-slot:heading>

    <div class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @if (session('success'))
            <div class="mb-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        <form action="{{ route('settings.employee-documents.update') }}" method="POST">
            @csrf
            @method('PUT')

            @php
                $labels = [
                    'ktp' => 'KTP',
                    'lamaran' => 'Lamaran Kerja',
                    'jaminan_bpkb' => 'Jaminan BPKB',
                    'jaminan_ijazah' => 'Jaminan Ijazah',
                    'kk' => 'Kartu Keluarga (KK)',
                ];
            @endphp

            <div class="space-y-3">
                @foreach ($labels as $key => $label)
                    <div class="grid items-center gap-3 rounded-lg border border-gray-200 p-4 sm:grid-cols-[1fr_140px]">
                        <label class="flex items-center gap-3 text-sm font-medium text-gray-800">
                            <input type="checkbox" name="{{ $key }}[enabled]" value="1" @checked($documents[$key]['enabled']) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            {{ $label }}
                        </label>
                        <div>
                            <label for="{{ $key }}_max_mb" class="mb-1 block text-xs text-gray-500">Maksimal (MB)</label>
                            <input id="{{ $key }}_max_mb" type="number" name="{{ $key }}[max_mb]" min="1" max="50" value="{{ old($key.'.max_mb', $documents[$key]['max_mb']) }}" class="h-10 w-full rounded-lg border-gray-300 text-sm">
                            @error($key.'.max_mb')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-7 flex justify-end gap-3">
                <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</x-app-layout>
