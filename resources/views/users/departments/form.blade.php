@php
    $editing = $department !== null;
    $selectedSupervisors = old('supervisors', $department?->supervisors->modelKeys() ?? []);
    $selectedSupervisors = is_array($selectedSupervisors) ? array_map('intval', $selectedSupervisors) : [];
    $input = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500';
@endphp

<x-app-layout :title="$editing ? 'Edit Divisi' : 'Tambah Divisi'">
    <x-slot:heading>
        <h1 class="font-display text-xl font-semibold text-[#1A1B23] sm:text-2xl">{{ $editing ? 'Edit Divisi' : 'Tambah Divisi' }}</h1>
        <p class="mt-0.5 text-xs text-[#64748B]">Atur informasi divisi dan siapa saja supervisor divisinya.</p>
    </x-slot:heading>

    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ $editing ? route('users.departments.update', $department) : route('users.departments.store') }}" class="mx-auto max-w-3xl space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-6">
            <h2 class="font-display text-base font-semibold text-[#1A1B23]">Informasi divisi</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="nama_departemen" class="mb-1.5 block text-sm font-medium text-gray-700">Nama divisi <span class="text-red-600">*</span></label>
                    <input id="nama_departemen" name="nama_departemen" value="{{ old('nama_departemen', $department?->nama_departemen) }}" maxlength="100" required class="{{ $input }}">
                    @error('nama_departemen')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="deskripsi" class="mb-1.5 block text-sm font-medium text-gray-700">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="2000" class="{{ $input }} h-auto py-3">{{ old('deskripsi', $department?->deskripsi) }}</textarea>
                    @error('deskripsi')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-6">
            <div>
                <h2 class="font-display text-base font-semibold text-[#1A1B23]">Supervisor divisi</h2>
                <p class="mt-1 text-xs leading-relaxed text-[#64748B]">
                    Boleh memilih lebih dari satu dan tidak wajib diisi. Calon supervisor harus memiliki izin melihat serta menyetujui setidaknya satu jenis pengajuan. Atasan langsung tetap menerima persetujuan lebih dahulu; supervisor divisi menjadi fallback sebelum HRD.
                </p>
            </div>

            @if ($supervisors->isEmpty())
                <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">Belum ada karyawan aktif dengan izin persetujuan yang dapat ditetapkan sebagai supervisor divisi.</p>
            @else
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($supervisors as $supervisor)
                        <label for="division-supervisor-{{ $supervisor->id_karyawan }}" class="flex cursor-pointer items-start gap-3 rounded-lg border border-[#E2E8F0] p-3 hover:bg-slate-50">
                            <input id="division-supervisor-{{ $supervisor->id_karyawan }}" type="checkbox" name="supervisors[]" value="{{ $supervisor->id_karyawan }}" @checked(in_array($supervisor->id_karyawan, $selectedSupervisors, true)) class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-[#1A1B23]">{{ $supervisor->nama_lengkap }}</span>
                                <span class="mt-0.5 block truncate text-xs text-[#64748B]">{{ $supervisor->jabatan ?: $supervisor->user?->role_label }}</span>
                                @if ($supervisor->department)
                                    <span class="block truncate text-[11px] text-[#64748B]">{{ $supervisor->department->nama_departemen }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
            @error('supervisors.*')<p class="mt-2 text-xs text-red-700">{{ $message }}</p>@enderror
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('users.departments.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#CBD5E1] px-4 text-sm font-semibold text-[#334155] hover:bg-slate-50">Batal</a>
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#1D4ED8] px-5 text-sm font-semibold text-white hover:bg-blue-800">{{ $editing ? 'Simpan perubahan' : 'Buat divisi' }}</button>
        </div>
    </form>
</x-app-layout>
