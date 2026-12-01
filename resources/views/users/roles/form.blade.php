@php
    $editing = $role !== null;
    $selectedPermissions = old('permissions', $role?->permissions ?? []);
    $selectedPermissions = is_array($selectedPermissions) ? $selectedPermissions : [];
    $input = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500';
@endphp

<x-app-layout :title="$editing ? 'Edit Role' : 'Tambah Role'">
    <x-slot:heading>
        <h1 class="font-display text-xl font-semibold text-[#1A1B23] sm:text-2xl">{{ $editing ? 'Edit Role' : 'Tambah Role' }}</h1>
        <p class="mt-0.5 text-xs text-[#64748B]">Pilih izin fitur dan cakupan data untuk role ini.</p>
    </x-slot:heading>

    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Ada isian yang perlu diperbaiki. Periksa kolom yang diberi tanda merah.</div>
    @endif

    <form method="POST" action="{{ $editing ? route('users.roles.update', $role) : route('users.roles.store') }}" class="mx-auto max-w-4xl space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-6">
            <h2 class="font-display text-base font-semibold text-[#1A1B23]">Informasi role</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nama_role" class="mb-1.5 block text-sm font-medium text-gray-700">Nama role <span class="text-red-600">*</span></label>
                    <input id="nama_role" name="nama_role" value="{{ old('nama_role', $role?->nama_role) }}" maxlength="100" required @readonly($role?->is_builtin) class="{{ $input }}">
                    @error('nama_role')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                    @if ($role?->is_builtin)
                        <p class="mt-1 text-xs text-[#64748B]">Nama role bawaan tidak dapat diubah.</p>
                    @endif
                </div>
                <div>
                    <label for="data_scope" class="mb-1.5 block text-sm font-medium text-gray-700">Cakupan data <span class="text-red-600">*</span></label>
                    @if ($role?->slug === 'super_admin')
                        <input type="hidden" name="data_scope" value="all">
                        <input id="data_scope" value="{{ $scopes['all'] }} (tetap)" disabled class="{{ $input }}">
                    @else
                        <select id="data_scope" name="data_scope" required class="{{ $input }}">
                            @foreach ($scopes as $value => $label)
                                <option value="{{ $value }}" @selected(old('data_scope', $role?->data_scope ?? 'own') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                    @error('data_scope')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
            @if ($editing && $role->users_count)
                <p class="mt-3 text-xs text-[#64748B]">Perubahan izin berlaku langsung untuk {{ $role->users_count }} pengguna dengan role ini.</p>
            @endif
        </section>

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-6">
            <div class="mb-4">
                <h2 class="font-display text-base font-semibold text-[#1A1B23]">Izin akses</h2>
                <p class="mt-1 text-xs text-[#64748B]">Hanya fitur yang dipilih yang dapat diakses oleh pengguna dengan role ini.</p>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($permissionGroups as $group => $permissions)
                    <fieldset class="rounded-lg border border-[#E2E8F0] p-4">
                        <legend class="px-1 text-sm font-semibold text-[#1A1B23]">{{ $group }}</legend>
                        <div class="mt-2 space-y-3">
                            @foreach ($permissions as $key => $label)
                                <label for="permission-{{ $loop->parent->index }}-{{ $loop->index }}" class="flex cursor-pointer items-start gap-2.5 text-sm text-[#334155]">
                                    <input id="permission-{{ $loop->parent->index }}-{{ $loop->index }}" type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $selectedPermissions, true)) class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
            @error('permissions')<p class="mt-3 text-xs text-red-700">{{ $message }}</p>@enderror
            @error('permissions.*')<p class="mt-3 text-xs text-red-700">{{ $message }}</p>@enderror
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('users.roles.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#CBD5E1] px-4 text-sm font-semibold text-[#334155] hover:bg-slate-50">Batal</a>
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#1D4ED8] px-5 text-sm font-semibold text-white hover:bg-blue-800">{{ $editing ? 'Simpan perubahan' : 'Buat role' }}</button>
        </div>
    </form>
</x-app-layout>
