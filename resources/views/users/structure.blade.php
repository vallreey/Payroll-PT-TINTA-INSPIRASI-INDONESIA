<x-app-layout title="Struktur & Persetujuan">
    <x-slot:heading>
        <div>
            <h1 class="font-display truncate text-base font-semibold text-[#1A1B23] sm:text-xl lg:text-2xl">Struktur & Persetujuan</h1>
            <p class="mt-0.5 truncate text-xs text-[#64748B]">Atur atasan langsung dan penanggung jawab pengajuan</p>
        </div>
    </x-slot:heading>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('users.index') }}" class="text-sm font-medium text-blue-700 hover:underline">← Kembali ke Manajemen Pengguna</a>
        <p class="text-xs text-gray-500">Satu pengajuan diproses oleh atasan langsung karyawan.</p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first('id_atasan') }}
        </div>
    @endif

    <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="structure-heading">
        <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-6">
            <h2 id="structure-heading" class="font-display text-base font-semibold text-[#1A1B23]">Atasan langsung karyawan</h2>
            <p class="mt-1 text-sm text-gray-600">
                Pilih siapa pun yang memiliki akun karyawan aktif sebagai atasan, tanpa dibatasi role akun.
                Atasan menerima pengajuan absensi, cuti, dan payroll bawahannya. Jika tidak ada atasan, pengajuan ditangani HRD.
            </p>
        </div>

        <form data-structure-search method="GET" action="{{ route('users.structure.index') }}" class="flex flex-col gap-3 border-b border-[#E2E8F0] px-4 py-4 sm:flex-row sm:items-center sm:px-6">
            <div class="relative min-w-0 flex-1">
                <label for="structure-search" class="sr-only">Cari nama, Employee ID, jabatan, divisi, atau atasan</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]"><x-icon name="search" size="size-4" /></span>
                <input id="structure-search" type="search" name="q" value="{{ $search }}" maxlength="100"
                       placeholder="Cari karyawan, jabatan, divisi, atau atasan"
                       class="h-10 w-full rounded-lg border border-[#CBD5E1] bg-white pl-9 pr-3 text-sm text-[#1A1B23] placeholder-[#64748B] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#1D4ED8] px-4 text-sm font-semibold text-white hover:bg-blue-800">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('users.structure.index') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-[#CBD5E1] px-4 text-sm font-semibold text-[#334155] hover:bg-slate-50">Reset</a>
                @endif
            </div>
            <p data-search-count aria-live="polite" class="text-xs text-[#64748B] sm:ml-auto">{{ $employees->total() }} karyawan ditemukan</p>
        </form>

        <div data-search-results>
            @include('users.partials.structure-results')
        </div>
    </section>
</x-app-layout>
