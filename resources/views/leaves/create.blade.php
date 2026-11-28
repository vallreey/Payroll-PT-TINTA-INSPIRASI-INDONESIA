@php
    $jenisOptions = $types->pluck('nama', 'kode')->all();
    $defaultJenis = old('jenis', $types->first()?->kode ?? '');
    $input = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500';
@endphp

<x-app-layout title="Ajukan Izin / Cuti">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Ajukan Izin / Cuti</h1>
        <p class="mt-0.5 text-xs text-gray-700">Pengajuan akan dikirim ke atasan untuk disetujui</p>
    </x-slot:heading>

    @if (session('error'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data" novalidate
          x-data="{ jenis: @js($defaultJenis), subJenis: @js(old('sub_jenis', '')), subOptions: @js($subJenis) }"
          class="max-w-2xl rounded-2xl bg-white p-5 shadow-card sm:p-6">
        @csrf

        <p class="mb-5 rounded-lg bg-sky-50 px-4 py-3 text-xs text-sky-900">
            Sisa kuota cuti tahunan yang bisa diajukan: <strong>{{ $available }} hari</strong>
            @if ($available !== (int) $employee->sisa_cuti)
                <span class="text-sky-700">(dari {{ $employee->sisa_cuti }} hari, sebagian sedang menunggu persetujuan)</span>
            @endif
        </p>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="jenis" label="Jenis pengajuan" :required="true">
                <select id="jenis" name="jenis" x-model="jenis"
                        @change="$nextTick(() => { if (!(subOptions[jenis] || []).includes(subJenis)) subJenis = '' })"
                        class="{{ $input }}">
                    <option value="" disabled>Pilih jenis pengajuan</option>
                    @foreach ($jenisOptions as $value => $label)
                        <option value="{{ $value }}" @selected($defaultJenis === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field name="sub_jenis" label="Kategori" hint="Wajib diisi jika diatur wajib untuk jenis pengajuan ini.">
                <select id="sub_jenis" name="sub_jenis" x-model="subJenis" class="{{ $input }}">
                    <option value="">Tanpa kategori</option>
                    <template x-for="option in (subOptions[jenis] || [])" :key="option">
                        <option :value="option" x-text="option"></option>
                    </template>
                </select>
            </x-field>

            <x-field name="tanggal_mulai" label="Tanggal mulai" :required="true">
                <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" min="{{ $minDate }}" required class="{{ $input }}">
            </x-field>

            <x-field name="tanggal_selesai" label="Tanggal selesai" :required="true">
                <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" min="{{ $minDate }}" required class="{{ $input }}">
            </x-field>
        </div>

        <x-field name="alasan" label="Alasan" :required="true" class="mt-5">
            <textarea id="alasan" name="alasan" rows="4" maxlength="1000" required class="w-full rounded-lg border border-gray-300 p-3 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">{{ old('alasan') }}</textarea>
        </x-field>

        <x-field name="dokumen" label="Lampiran (opsional)" class="mt-5"
                 :hint="'JPG, PNG, atau PDF, maksimal '.round($documentMaxKb / 1024, 1).' MB. Persyaratan lampiran mengikuti aturan kategori.'">
            <input id="dokumen" type="file" name="dokumen" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                   class="block w-full text-xs text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-sky-50 file:px-4 file:py-2.5 file:text-xs file:text-sky-800 hover:file:bg-sky-100">
        </x-field>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('leaves.index') }}" class="rounded-lg border border-gray-300 bg-white px-6 py-2.5 text-sm text-gray-900 hover:bg-gray-50">Batal</a>
            <button type="submit" class="rounded-lg bg-gradient-to-r from-cyan-500 to-indigo-700 px-6 py-2.5 text-sm font-medium text-white shadow-card hover:opacity-90">Kirim Pengajuan</button>
        </div>
    </form>
</x-app-layout>
