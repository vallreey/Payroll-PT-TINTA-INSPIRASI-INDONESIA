@php
    $selectedDepartmentIds = old('department_ids', []);
    $selectedDepartmentIds = is_array($selectedDepartmentIds) ? array_map('strval', $selectedDepartmentIds) : [];
@endphp

<x-app-layout title="Pengumuman">
    <x-slot:heading>
        <h1 class="font-display text-xl font-semibold text-[#1A1B23] sm:text-2xl">Pengumuman</h1>
        <p class="mt-0.5 text-xs text-[#64748B]">Informasi perusahaan untuk seluruh karyawan atau divisi tertentu.</p>
    </x-slot:heading>

    @if (session('success'))
        <div role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    @if ($canManage)
        <section id="announcement-form" class="mb-5 rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="announcement-form-heading">
            <h2 id="announcement-form-heading" class="font-display text-base font-semibold text-[#1A1B23]">Buat pengumuman</h2>
            <p class="mt-1 text-xs text-[#64748B]">
                @if ($canManageRoles)
                    Atur siapa yang boleh membuat pengumuman melalui
                    <a href="{{ route('users.roles.index') }}" class="font-semibold text-[#1D4ED8] hover:underline">Manajemen Role</a>
                    pada izin “Membuat pengumuman”.
                @else
                    Izin pembuat pengumuman diatur oleh Super Admin melalui Manajemen Role.
                @endif
            </p>
            <form method="POST" action="{{ route('announcements.store') }}" class="mt-4 space-y-4" x-data="{ target: @js(old('target', 'all')) }">
                @csrf
                <div>
                    <label for="judul" class="mb-1.5 block text-sm font-medium text-[#334155]">Judul</label>
                    <input id="judul" name="judul" type="text" maxlength="150" required value="{{ old('judul') }}"
                           class="min-h-10 w-full rounded-md border border-[#CBD5E1] px-3 text-sm focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                </div>
                <div>
                    <label for="isi" class="mb-1.5 block text-sm font-medium text-[#334155]">Isi pengumuman</label>
                    <textarea id="isi" name="isi" rows="5" maxlength="10000" required
                              class="w-full rounded-md border border-[#CBD5E1] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">{{ old('isi') }}</textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="target" class="mb-1.5 block text-sm font-medium text-[#334155]">Penerima</label>
                        <select id="target" name="target" x-model="target" required
                                class="min-h-10 w-full rounded-md border border-[#CBD5E1] bg-white px-3 text-sm focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                            <option value="all">Semua karyawan</option>
                            <option value="department" @disabled($departments->isEmpty())>Divisi tertentu</option>
                        </select>
                    </div>
                    <fieldset x-show="target === 'department'" x-cloak x-bind:disabled="target !== 'department'"
                              class="rounded-md border border-[#CBD5E1] px-3 pb-3 pt-1">
                        <legend class="px-1 text-sm font-medium text-[#334155]">Divisi tujuan</legend>
                        <p class="mb-2 text-xs text-[#64748B]">Pilih satu atau beberapa divisi.</p>
                        <div class="max-h-48 space-y-2 overflow-y-auto">
                            @forelse ($departments as $department)
                                <label for="department-{{ $department->id_departemen }}" class="flex cursor-pointer items-center gap-2 text-sm text-[#334155]">
                                    <input id="department-{{ $department->id_departemen }}" type="checkbox" name="department_ids[]"
                                           value="{{ $department->id_departemen }}"
                                           @checked(in_array((string) $department->id_departemen, $selectedDepartmentIds, true))
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span>{{ $department->nama_departemen }}</span>
                                </label>
                            @empty
                                <p class="text-sm text-[#64748B]">Belum ada divisi yang tersedia.</p>
                            @endforelse
                        </div>
                    </fieldset>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-md bg-[#1D4ED8] px-4 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                        <x-icon name="plus" size="size-4" /> Terbitkan
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="announcement-list-heading">
        <h2 id="announcement-list-heading" class="font-display text-base font-semibold text-[#1A1B23]">Daftar pengumuman</h2>
        @if ($announcements->isNotEmpty())
            <div class="mt-3 divide-y divide-[#E2E8F0]">
                @foreach ($announcements as $announcement)
                    <article class="py-4 first:pt-1 last:pb-1">
                        <a href="{{ route('announcements.show', $announcement) }}" class="block rounded focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-display text-sm font-semibold text-[#1A1B23]">{{ $announcement->judul }}</h3>
                                <span class="text-xs text-[#64748B]">{{ $announcement->created_at->locale('id')->translatedFormat('j F Y, H.i') }}</span>
                            </div>
                            <p class="mt-1 line-clamp-3 whitespace-pre-line text-sm text-[#475569]">{{ $announcement->isi }}</p>
                            <p class="mt-2 text-xs text-[#64748B]">
                                Untuk:                                 {{ $announcement->audienceLabel() }}
                                <span aria-hidden="true">·</span>
                                {{ $announcement->creator?->employee?->nama_lengkap ?? $announcement->creator?->username ?? 'Admin' }}
                            </p>
                        </a>
                    </article>
                @endforeach
            </div>
            <div class="mt-4">{{ $announcements->links() }}</div>
        @else
            <p class="mt-4 rounded-lg border border-dashed border-[#CBD5E1] px-4 py-10 text-center text-sm text-[#64748B]">Belum ada pengumuman untuk Anda.</p>
        @endif
    </section>
</x-app-layout>
