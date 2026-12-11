<x-app-layout title="Manajemen Role">
    <x-slot:heading>
        <h1 class="font-display text-xl font-semibold text-[#1A1B23] sm:text-2xl">Manajemen Role</h1>
        <p class="mt-0.5 text-xs text-[#64748B]">Buat role sesuai struktur perusahaan dan atur izin aksesnya.</p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <section class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-6">
        <div class="mb-5 flex items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-base font-semibold text-[#1A1B23]">Role</h2>
                <p class="mt-1 text-xs text-[#64748B]">Atur izin akses dan cakupan untuk setiap role.</p>
            </div>
            <a href="{{ route('users.roles.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#1D4ED8] px-4 text-sm font-semibold text-white hover:bg-blue-800">
                <x-icon name="plus" size="size-4" /> Tambah role
            </a>
        </div>

        @if ($roles->isEmpty())
            <p class="rounded-lg border border-dashed border-[#CBD5E1] px-4 py-10 text-center text-sm text-[#64748B]">Belum ada role.</p>
        @else
            <div class="divide-y divide-[#E2E8F0]">
                @foreach ($roles as $role)
                    <article class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-[#1A1B23]">{{ $role->nama_role }}</h3>
                            <p class="mt-1 text-xs text-[#64748B]">
                                {{ $role->users_count }} pengguna
                                <span aria-hidden="true">·</span>
                                Cakupan: {{ $scopes[$role->data_scope] }}
                                <span aria-hidden="true">·</span>
                                {{ count($role->permissions) }} izin
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ route('users.roles.edit', $role) }}" class="inline-flex min-h-9 items-center rounded-lg border border-[#CBD5E1] px-3 text-xs font-semibold text-[#334155] hover:bg-slate-50">Edit</a>
                            @unless ($role->is_builtin)
                                <form method="POST" action="{{ route('users.roles.destroy', $role) }}" onsubmit="return confirm('Hapus role {{ e($role->nama_role) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-9 items-center rounded-lg border border-red-200 px-3 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                </form>
                            @endunless
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <div class="mt-4">
        <a href="{{ route('users.index') }}" class="text-sm font-medium text-[#1D4ED8] hover:underline">Kembali ke Manajemen Pengguna</a>
    </div>
</x-app-layout>
