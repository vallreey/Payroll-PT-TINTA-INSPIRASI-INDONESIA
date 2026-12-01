@php
    use App\Models\User;

    // Warna lencana peran (class ditulis utuh agar terdeteksi Tailwind)
    $roleStyle = [
        'super_admin' => 'border-[#EEF2FF] bg-[#EEF2FF] text-[#4338CA]',
        'hrd' => 'border-[#FCE7F3] bg-[#FCE7F3] text-[#BE185D]',
        'supervisor' => 'border-[#DBEAFE] bg-[#DBEAFE] text-[#1E40AF]',
        'direktur' => 'border-[#DCFCE7] bg-[#DCFCE7] text-[#15803D]',
        'karyawan' => 'border-[#FEF3C7] bg-[#FEF3C7] text-[#92400E]',
    ];

    // Label + warna status tampilan (User::display_status)
    $statusStyle = [
        'aktif' => ['Aktif', 'border-[#DCFCE7] bg-[#DCFCE7] text-[#15803D]'],
        'nonaktif' => ['Nonaktif', 'border-[#E2E8F0] bg-[#F8FAFC] text-[#64748B]'],
        'menunggu' => ['Menunggu', 'border-[#FEF3C7] bg-[#FEF3C7] text-[#92400E]'],
        'ditolak' => ['Ditolak', 'border-[#FFDAD6] bg-[#FFDAD6] text-[#93000A]'],
    ];

    // Query dasar untuk tautan tab: semua filter kecuali peran dan halaman
    $base = request()->except(['role', 'page']);
    $tabUrl = fn (?string $role) => route('users.index', array_filter($base + ['role' => $role], fn ($v) => $v !== null && $v !== ''));

    $photo = fn (User $u) => $u->foto_profil ? asset('storage/'.ltrim($u->foto_profil, '/')) : null;
@endphp

<x-app-layout title="Manajemen Pengguna">

    <x-slot:heading>
        <h1 class="font-display truncate text-base font-semibold text-[#1A1B23] sm:text-xl lg:text-2xl">Manajemen Pengguna</h1>
        <p class="mt-0.5 truncate text-xs text-[#64748B]">Kelola akun pengguna terdaftar</p>
    </x-slot:heading>

    {{-- Rentang tanggal registrasi, di pojok kanan atas seperti prototype --}}
    <x-slot:actions>
        <div class="relative" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
            <button type="button" @click="open = !open" aria-haspopup="true" :aria-expanded="open.toString()"
                    class="flex h-10 items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-xs text-gray-800 shadow-card hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-blue-500">
                <x-icon name="calendar" size="size-4" />
                <span class="sr-only sm:not-sr-only">{{ $rangeLabel }}</span>
                <x-icon name="chevron-down" size="size-4" class="hidden sm:block" />
            </button>

            <form x-cloak x-show="open" x-transition method="GET" action="{{ route('users.index') }}"
                  class="absolute right-0 z-30 mt-2 w-72 max-w-[calc(100vw-1.5rem)] space-y-3 rounded-xl bg-white p-4 shadow-lg ring-1 ring-gray-100">
                {{-- Pertahankan filter lain saat rentang tanggal diterapkan --}}
                <input type="hidden" name="q" value="{{ $filters['q'] }}">
                <input type="hidden" name="role" value="{{ $filters['role'] }}">
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                <p class="text-xs font-medium text-gray-900">Tanggal akun terdaftar</p>
                <div>
                    <label for="range-from" class="mb-1 block text-xs text-gray-600">Dari</label>
                    <input id="range-from" type="date" name="from" value="{{ $filters['from']?->toDateString() }}"
                           class="h-10 w-full rounded-lg border border-gray-300 px-3 text-xs text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label for="range-to" class="mb-1 block text-xs text-gray-600">Sampai</label>
                    <input id="range-to" type="date" name="to" value="{{ $filters['to']?->toDateString() }}"
                           class="h-10 w-full rounded-lg border border-gray-300 px-3 text-xs text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="submit" class="h-10 flex-1 rounded-lg bg-blue-600 text-xs font-medium text-white hover:bg-blue-700">Terapkan</button>
                    <a href="{{ route('users.index', array_filter(['q' => $filters['q'], 'role' => $filters['role'], 'status' => $filters['status']])) }}"
                       class="flex h-10 flex-1 items-center justify-center rounded-lg border border-gray-300 text-xs text-gray-700 hover:bg-gray-50">Reset</a>
                </div>
            </form>
        </div>
    </x-slot:actions>

    {{-- Pesan hasil aksi --}}
    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    {{-- ================= KARTU RINGKASAN (2x2 di mobile) ================= --}}
    <section aria-label="Ringkasan akun" class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4">
        @foreach ([
            ['Total Pengguna', $stats['total'], 'Semua akun terdaftar', 'employees', 'bg-[#EEF2FF] text-[#4338CA]'],
            ['Pengguna Aktif', $stats['aktif'], $stats['aktif_pct'].'% dari total', 'users', 'bg-[#DCFCE7] text-[#15803D]'],
            ['Nonaktif', $stats['nonaktif'], $stats['nonaktif_pct'].'% dari total', 'power', 'bg-[#FEF3C7] text-[#92400E]'],
            ['Menunggu', $stats['menunggu'], $stats['ditolak'] > 0 ? $stats['ditolak'].' ditolak' : 'Perlu Super Admin', 'attendance', 'bg-[#FFDAD6] text-[#93000A]'],
        ] as [$label, $value, $caption, $icon, $tone])
            <article class="flex flex-col justify-between gap-2 rounded-lg border border-[#E2E8F0] bg-white p-3.5 shadow-sm sm:p-5">
                <div class="flex items-center gap-2">
                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full {{ $tone }}"><x-icon :name="$icon" size="size-4" /></span>
                    <p class="truncate text-xs text-[#64748B] sm:text-sm">{{ $label }}</p>
                </div>
                <p class="font-display text-xl font-bold tabular-nums text-[#1A1B23] sm:text-2xl">{{ $value }}</p>
                <p class="truncate text-xs text-[#64748B]">{{ $caption }}</p>
            </article>
        @endforeach
    </section>

    {{-- ================= DATA PENGGUNA ================= --}}
    <section class="mt-4 min-w-0 rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:mt-6 sm:p-5" aria-labelledby="users-heading">

        {{-- Judul + tombol tambah + filter --}}
        <div class="flex items-center justify-between gap-3">
            <h2 id="users-heading" class="font-display text-base font-semibold text-[#1A1B23]">Data Pengguna</h2>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <a href="{{ route('users.roles.index') }}"
                   class="inline-flex items-center gap-1.5 rounded border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                    Kelola Role
                </a>
                <a href="{{ route('users.departments.index') }}"
                   class="inline-flex items-center gap-1.5 rounded border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                    Kelola Divisi
                </a>
                <a href="{{ route('users.structure.index') }}"
                   class="inline-flex items-center gap-1.5 rounded border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                    Atur Atasan
                </a>
                <a href="{{ route('users.create') }}"
                   class="inline-flex items-center gap-1.5 rounded bg-[#1D4ED8] px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                    <x-icon name="plus" size="size-4" />
                    <span class="sm:hidden">Tambah</span>
                    <span class="hidden sm:inline">Buat Akun</span>
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('users.index') }}" role="search" class="mt-4 flex flex-col gap-2.5 lg:flex-row lg:flex-wrap lg:items-center lg:gap-3">
            {{-- Pertahankan tab peran dan rentang tanggal --}}
            @if ($filters['from'])<input type="hidden" name="from" value="{{ $filters['from']->toDateString() }}">@endif
            @if ($filters['to'])<input type="hidden" name="to" value="{{ $filters['to']->toDateString() }}">@endif
            @if ($filters['role'] === 'lainnya')<input type="hidden" name="role" value="lainnya">@endif

            <div class="relative min-w-0 flex-1">
                <label for="user-search" class="sr-only">Cari nama atau email</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]"><x-icon name="search" size="size-4" /></span>
                <input id="user-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search"
                       class="h-10 w-full rounded border border-[#E2E8F0] bg-white pl-9 pr-3 text-sm text-[#1A1B23] placeholder-[#64748B] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:text-xs">
            </div>

            <div class="grid {{ $filters['role'] !== 'lainnya' ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5 lg:contents">
                @if ($filters['role'] !== 'lainnya')
                    <div class="relative min-w-0">
                        <label for="user-role" class="sr-only">Peran</label>
                        <select id="user-role" name="role" @change="$el.form.requestSubmit()"
                                class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-36">
                            <option value="">Semua Role</option>
                            @foreach ($roleOptions as $value => $label)
                                <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
                    </div>
                @endif

                <div class="relative min-w-0">
                    <label for="user-status" class="sr-only">Status</label>
                    <select id="user-status" name="status" @change="$el.form.requestSubmit()"
                            class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-36">
                        <option value="">Semua Status</option>
                        @foreach ($statusStyle as $value => [$label])
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
                </div>
            </div>

            <span class="hidden h-10 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 text-xs font-medium tabular-nums text-[#64748B] lg:flex" title="Jumlah filter aktif (peran, status, tanggal)">
                <x-icon name="filter" size="size-4" /> {{ $activeFilters }}/3
            </span>
        </form>

        {{-- Tab peran: bisa digeser di layar sempit --}}
        <nav aria-label="Filter peran" class="mt-4 overflow-x-auto border-b border-[#E2E8F0]">
            <ul class="flex min-w-max gap-5">
                @foreach ($tabs as $role => $label)
                    @php $current = ($filters['role'] ?? null) === $role; @endphp
                    <li>
                        <a href="{{ $tabUrl($role) }}" @if ($current) aria-current="page" @endif
                           class="-mb-px block border-b-2 px-1 pb-2.5 text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-[#1D4ED8] {{ $current ? 'border-[#1D4ED8] font-semibold text-[#1D4ED8]' : 'border-transparent text-[#64748B] hover:text-[#1A1B23]' }}">{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Mobile Clean User Cards (Zero Horizontal Clipping) --}}
        <div class="mt-3 divide-y divide-[#E2E8F0] md:hidden">
            @forelse ($rows as $u)
                @php $status = $statusStyle[$u->display_status]; @endphp
                <article class="flex items-center justify-between gap-2.5 py-3 first:pt-1 last:pb-1">
                    <x-avatar :name="$u->nama_tampil" :photo="$photo($u)" size="size-9" />
                    <div class="min-w-0 flex-1">
                        <h3 class="font-display truncate text-sm font-semibold text-[#1A1B23]">
                            {{ $u->nama_tampil }}
                            @if ($u->is(auth()->user()))<span class="ml-1 text-xs font-normal text-[#64748B]">(Anda)</span>@endif
                        </h3>
                        <p class="truncate text-xs text-[#64748B]">{{ $u->email }}</p>
                        <p class="truncate text-[11px] text-[#64748B]">
                            {{ $u->employee?->department?->nama_departemen ?? '-' }}
                            <span aria-hidden="true">·</span>
                            {{ $status[0] }}
                            <span aria-hidden="true">·</span>
                            {{ $u->terakhir_aktif_label }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <span class="rounded border px-2 py-1 text-xs font-medium {{ $roleStyle[$u->assignedRoleSlug()] ?? 'border-[#E2E8F0] bg-white text-[#334155]' }}">{{ $u->role_label }}</span>
                        <x-row-menu label="Aksi untuk {{ $u->nama_tampil }}" icon-only>
                            <a href="{{ route('users.edit', $u) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-700 hover:bg-gray-50">
                                <x-icon name="pencil" size="size-4" /> Edit akun
                            </a>
                            <a href="{{ route('users.edit', $u) }}#reset-password" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-700 hover:bg-gray-50">
                                <x-icon name="key" size="size-4" /> Reset kata sandi
                            </a>
                            @can('decide', $u)
                                <form method="POST" action="{{ route('users.approve', $u) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-green-700 hover:bg-green-50"><x-icon name="check" size="size-4" /> Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('users.reject', $u) }}" onsubmit="return confirm('Tolak registrasi {{ e($u->nama_tampil) }}?')">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-red-700 hover:bg-red-50"><x-icon name="x" size="size-4" /> Tolak</button>
                                </form>
                            @endcan
                            @if ($u->status_persetujuan === 'approved')
                                @can('toggleStatus', $u)
                                    <form method="POST" action="{{ route('users.status', $u) }}"
                                          @if ($u->status === 'aktif') onsubmit="return confirm('Nonaktifkan akun {{ e($u->nama_tampil) }}? Pengguna langsung keluar dan tidak bisa login.')" @endif>
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $u->status === 'aktif' ? 'nonaktif' : 'aktif' }}">
                                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs {{ $u->status === 'aktif' ? 'text-red-700 hover:bg-red-50' : 'text-green-700 hover:bg-green-50' }}">
                                            <x-icon :name="$u->status === 'aktif' ? 'power' : 'check'" size="size-4" />
                                            {{ $u->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endcan
                            @endif
                        </x-row-menu>
                    </div>
                </article>
            @empty
                <div class="my-3 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-6 text-center text-sm text-[#64748B]">
                    @if ($activeFilters > 0 || $filters['q'] !== '')
                        Tidak ada akun yang cocok dengan filter ini.
                        <a href="{{ route('users.index') }}" class="font-semibold text-[#1D4ED8] hover:underline">Reset filter</a>
                    @else
                        Belum ada akun.
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Desktop Tabel --}}
        <div class="mt-4 hidden overflow-x-auto rounded-lg border border-[#E2E8F0] md:block">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-xs font-semibold text-[#434655]">
                        <th scope="col" class="px-3 py-3 whitespace-nowrap">Employee Name</th>
                        <th scope="col" class="px-3 py-3 whitespace-nowrap">Email</th>
                        <th scope="col" class="px-3 py-3 whitespace-nowrap">Role</th>
                        <th scope="col" class="px-3 py-3 whitespace-nowrap">Divisi</th>
                        <th scope="col" class="px-3 py-3 whitespace-nowrap">Status</th>
                        <th scope="col" class="px-3 py-3 whitespace-nowrap">Terakhir Aktif</th>
                        <th scope="col" class="px-3 py-3 text-center whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($rows as $u)
                            @php $status = $statusStyle[$u->display_status]; @endphp
                            <tr>
                                <td data-label="Pengguna" class="px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="hidden sm:inline-flex"><x-avatar :name="$u->nama_tampil" :photo="$photo($u)" size="size-10" /></span>
                                        <span class="block max-w-37.5 truncate whitespace-nowrap text-gray-900" title="{{ $u->nama_tampil }}">
                                            {{ $u->nama_tampil }}
                                            @if ($u->is(auth()->user()))<span class="ml-1 text-[11px] text-gray-400">(Anda)</span>@endif
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Email" class="max-w-[170px] truncate whitespace-nowrap px-3 py-3 text-gray-700" title="{{ $u->email }}">{{ $u->email }}</td>
                                <td data-label="Peran" class="px-3 py-3">
                                    <span class="inline-flex whitespace-nowrap rounded-md border px-2.5 py-1 text-xs font-medium {{ $roleStyle[$u->assignedRoleSlug()] ?? 'border-[#E2E8F0] bg-white text-[#334155]' }}">{{ $u->role_label }}</span>
                                </td>
                                <td data-label="Divisi" class="whitespace-nowrap px-3 py-3 text-gray-700">{{ $u->employee?->department?->nama_departemen ?? '-' }}</td>
                                <td data-label="Status" class="px-3 py-3">
                                    <span class="inline-flex whitespace-nowrap rounded-md border px-2.5 py-1 text-xs font-medium {{ $status[1] }}">{{ $status[0] }}</span>
                                </td>
                                <td data-label="Terakhir Aktif" class="whitespace-nowrap px-3 py-3 text-xs text-gray-700">{{ $u->terakhir_aktif_label }}</td>
                                <td data-label="Aksi" class="px-3 py-3 text-center">
                                    {{-- Menu aksi ⋮: isi menyesuaikan status akun dan hak akses --}}
                                    <x-row-menu label="Aksi untuk {{ $u->nama_tampil }}" icon-only>
                                        <a href="{{ route('users.edit', $u) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-700 hover:bg-gray-50">
                                            <x-icon name="pencil" size="size-4" /> Edit akun
                                        </a>
                                        <a href="{{ route('users.edit', $u) }}#reset-password" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-700 hover:bg-gray-50">
                                            <x-icon name="key" size="size-4" /> Reset kata sandi
                                        </a>

                                        @can('decide', $u)
                                            <form method="POST" action="{{ route('users.approve', $u) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-green-700 hover:bg-green-50"><x-icon name="check" size="size-4" /> Setujui</button>
                                            </form>
                                            <form method="POST" action="{{ route('users.reject', $u) }}" onsubmit="return confirm('Tolak registrasi {{ e($u->nama_tampil) }}?')">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-red-700 hover:bg-red-50"><x-icon name="x" size="size-4" /> Tolak</button>
                                            </form>
                                        @endcan

                                        @if ($u->status_persetujuan === 'approved')
                                            @can('toggleStatus', $u)
                                                <form method="POST" action="{{ route('users.status', $u) }}"
                                                      @if ($u->status === 'aktif') onsubmit="return confirm('Nonaktifkan akun {{ e($u->nama_tampil) }}? Pengguna langsung keluar dan tidak bisa login.')" @endif>
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $u->status === 'aktif' ? 'nonaktif' : 'aktif' }}">
                                                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs {{ $u->status === 'aktif' ? 'text-red-700 hover:bg-red-50' : 'text-green-700 hover:bg-green-50' }}">
                                                        <x-icon :name="$u->status === 'aktif' ? 'power' : 'check'" size="size-4" />
                                                        {{ $u->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endcan
                                        @endif
                                    </x-row-menu>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-14 text-center text-sm text-gray-500">
                                    @if ($activeFilters > 0 || $filters['q'] !== '')
                                        Tidak ada akun yang cocok dengan filter ini.
                                        <a href="{{ route('users.index') }}" class="font-medium text-blue-600 hover:underline">Reset filter</a>
                                    @else
                                        Belum ada akun.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Ringkasan jumlah + pagination --}}
            <div class="mt-4 flex flex-col items-center gap-3 border-t border-[#E2E8F0] pt-4 sm:flex-row sm:justify-between">
                <p class="text-xs tabular-nums text-[#64748B]">
                    @if ($rows->total() > 0) Menampilkan {{ $rows->firstItem() }} - {{ $rows->lastItem() }} dari {{ $rows->total() }} data @else Tidak ada data @endif
                </p>
                {{ $rows->onEachSide(1)->links('components.pagination') }}
            </div>
    </section>
</x-app-layout>
