@php
    use App\Models\Employee;
    use Illuminate\Support\Facades\Route as RouteFacade;

    // Warna per jenis kepegawaian: kotak legenda dan lencana tabel (class ditulis utuh untuk Tailwind)
    $statusStyle = [
        'tetap' => ['bg-[#1D4ED8]', 'bg-[#EEF2FF] text-[#4338CA]'],
        'kontrak' => ['bg-[#D97706]', 'bg-[#FEF3C7] text-[#92400E]'],
        'percobaan' => ['bg-[#2563EB]', 'bg-[#DBEAFE] text-[#1E40AF]'],
    ];
    $genderStyle = [
        'L' => ['bg-[#16A34A]', 'bg-[#DCFCE7] text-[#15803D]'],
        'P' => ['bg-[#FCE7F3]', 'bg-[#FCE7F3] text-[#BE185D]'],
    ];

    // Isi dropdown Status: tiga jenis kepegawaian + nonaktif
    $statusOptions = Employee::STATUS_KEPEGAWAIAN + ['nonaktif' => 'Nonaktif'];

    $has = fn (string $name) => RouteFacade::has($name);
    $query = request()->query();
    $genderKinds = collect($summary['gender'])->filter(fn ($n) => $n > 0)->count();
@endphp

<x-app-layout title="Karyawan">

    <x-slot:heading>
        <h1 class="font-display truncate text-base font-semibold text-[#1A1B23] sm:text-xl lg:text-2xl">Karyawan</h1>
        <p class="mt-0.5 truncate text-xs text-[#64748B]">Gambaran umum karyawan di perusahaan</p>
    </x-slot:heading>

    {{-- Pesan hasil aksi (tambah, ubah, nonaktifkan) --}}
    @if (session('status'))
        <div role="status" class="mb-4 rounded-lg border border-[#DCFCE7] bg-[#DCFCE7] px-4 py-3 text-sm text-[#15803D]">{{ session('status') }}</div>
    @endif

    {{-- ================= KARTU RINGKASAN ================= --}}
    <section class="rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="list-heading">
        <div class="flex items-center justify-between gap-3">
            <h2 id="list-heading" class="font-display text-base font-semibold text-[#1A1B23]">List Karyawan</h2>

            {{-- Tombol tambah karyawan: hanya untuk yang berhak --}}
            @can('create', Employee::class)
                <a href="{{ route('employees.create') }}" aria-label="Tambah karyawan"
                   class="inline-flex size-9 shrink-0 items-center justify-center rounded border border-[#E2E8F0] bg-white text-[#1A1B23] hover:bg-slate-50 hover:text-[#1D4ED8] focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                    <x-icon name="plus" size="size-5" />
                </a>
            @endcan
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
            {{-- Status kepegawaian --}}
            <div class="flex flex-col gap-2.5 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-3.5 sm:p-4">
                <div class="flex items-baseline justify-between">
                    <h3 class="text-[13px] font-medium text-[#1A1B23]">Status</h3>
                    <span class="font-display text-base font-semibold tabular-nums text-[#1D4ED8]">{{ $summary['total'] }} People</span>
                </div>
                <ul class="space-y-1.5 text-xs">
                    @foreach (Employee::STATUS_KEPEGAWAIAN as $key => $label)
                        <li class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2">
                                <span class="size-3 shrink-0 rounded-sm {{ $statusStyle[$key][0] }}" aria-hidden="true"></span>
                                <span class="text-[#1A1B23]">{{ $label }}</span>
                            </span>
                            <span class="tabular-nums text-[#64748B]">{{ $summary['status'][$key] }} People</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Gender --}}
            <div class="flex flex-col gap-2.5 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-3.5 sm:p-4">
                <div class="flex items-baseline justify-between">
                    <h3 class="text-[13px] font-medium text-[#1A1B23]">Gender</h3>
                    <span class="font-display text-base font-semibold tabular-nums text-[#1D4ED8]">{{ $genderKinds }} Gender</span>
                </div>
                <ul class="space-y-1.5 text-xs">
                    @foreach (Employee::GENDER as $key => $label)
                        <li class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2">
                                <span class="size-3 shrink-0 rounded-sm {{ $genderStyle[$key][0] }}" aria-hidden="true"></span>
                                <span class="text-[#1A1B23]">{{ $label }}</span>
                            </span>
                            <span class="tabular-nums text-[#64748B]">{{ $summary['gender'][$key] }} People</span>
                        </li>
                    @endforeach
                    @if ($summary['gender_missing'] > 0)
                        <li class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2">
                                <span class="size-3 shrink-0 rounded-sm bg-[#E2E8F0]" aria-hidden="true"></span>
                                <span class="text-[#1A1B23]">Belum diisi</span>
                            </span>
                            <span class="tabular-nums text-[#64748B]">{{ $summary['gender_missing'] }} People</span>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </section>

    {{-- ================= DAFTAR + FILTER ================= --}}
    <section class="mt-4 min-w-0 rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:mt-6 sm:p-5" aria-label="Daftar karyawan">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-base font-semibold text-[#1A1B23]">Data Karyawan</h2>
            <span class="inline-flex items-center gap-1 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1 text-xs font-medium tabular-nums text-[#64748B] lg:hidden" title="Jumlah filter aktif (tanggal, divisi, status)">
                <x-icon name="filter" size="size-3.5" /> {{ $activeFilters }}/3
            </span>
        </div>

        {{-- Toolbar: pencarian, tanggal, divisi, status, ekspor --}}
        <form data-live-page-search data-live-results="#employee-search-results" data-live-pagination="#employee-search-pagination"
              data-live-count="#employee-search-count" data-count-label="karyawan"
              method="GET" action="{{ route('employees.index') }}" role="search" class="mt-4 flex flex-col gap-2.5 lg:flex-row lg:flex-wrap lg:items-center lg:gap-3">
            <span class="hidden h-10 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 text-xs font-medium tabular-nums text-[#64748B] lg:flex" title="Jumlah filter aktif (tanggal, divisi, status)">
                <x-icon name="filter" size="size-4" /> {{ $activeFilters }}/3
            </span>

            <div class="relative min-w-0 flex-1">
                <label for="emp-search" class="sr-only">Cari nama atau Employee ID</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]"><x-icon name="search" size="size-4" /></span>
                <input id="emp-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search"
                       class="h-10 w-full rounded border border-[#E2E8F0] bg-white pl-9 pr-3 text-sm text-[#1A1B23] placeholder-[#64748B] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:text-xs">
            </div>

            <div class="grid grid-cols-2 gap-2.5 lg:contents">
                <div class="min-w-0">
                    <label for="emp-date" class="sr-only">Bergabung sampai tanggal</label>
                    <input id="emp-date" type="date" name="date" value="{{ $filters['date']?->toDateString() }}" title="Bergabung sampai tanggal" @change="$el.form.requestSubmit()"
                           class="h-10 w-full rounded border border-[#E2E8F0] bg-white px-3 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                </div>

                <div class="relative min-w-0">
                    <label for="emp-division" class="sr-only">Divisi</label>
                    <select id="emp-division" name="division" @change="$el.form.requestSubmit()"
                            class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-36">
                        <option value="">Divisi</option>
                        @foreach ($departments as $d)
                            <option value="{{ $d->id_departemen }}" @selected($filters['division'] === $d->id_departemen)>{{ $d->nama_departemen }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
                </div>
            </div>

            <div class="relative">
                <label for="emp-status" class="sr-only">Status</label>
                <select id="emp-status" name="status" @change="$el.form.requestSubmit()"
                        class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-36">
                    <option value="">Status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
            </div>

            {{-- Ekspor mengikuti filter yang sedang aktif --}}
            <div class="grid grid-cols-2 gap-2.5 pt-0.5 lg:contents">
                <a data-live-search-export="xlsx" href="{{ route('employees.export.xlsx', $query) }}"
                   class="inline-flex h-10 items-center justify-center gap-1.5 rounded bg-[#DCFCE7] px-3 text-[13px] font-medium text-[#15803D] hover:bg-emerald-200/70 focus-visible:outline-2 focus-visible:outline-[#15803D]">
                    <x-icon name="excel" size="size-4" /> Export Excel
                </a>
                <a data-live-search-export="print" href="{{ route('employees.export.print', $query) }}" target="_blank" rel="noopener"
                   class="inline-flex h-10 items-center justify-center gap-1.5 rounded bg-[#FFDAD6] px-3 text-[13px] font-medium text-[#93000A] hover:bg-red-200/70 focus-visible:outline-2 focus-visible:outline-[#93000A]">
                    <x-icon name="pdf" size="size-4" /> Export PDF
                </a>
            </div>
        </form>

        <p id="employee-search-count" aria-live="polite" class="mt-2 text-xs text-[#64748B]">{{ $rows->total() }} karyawan ditemukan</p>

        {{-- Mobile Compact Employee Cards --}}
        <div id="employee-search-results" data-live-page-results data-result-count="{{ $rows->total() }}">
        <div class="mt-4 flex flex-col gap-3 md:hidden">
            @forelse ($rows as $e)
                <article class="flex flex-col gap-2.5 rounded-md border border-[#E2E8F0] p-3.5 {{ $e->status === 'nonaktif' ? 'bg-slate-50/80' : 'bg-white' }}">
                    <header class="flex items-center justify-between gap-2.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-avatar :name="$e->nama_lengkap" :photo="$e->photo_url" size="size-10" />
                            <div class="min-w-0">
                                <h3 class="font-display truncate text-sm font-semibold text-[#1A1B23]">{{ $e->nama_lengkap }}</h3>
                                <p class="truncate text-xs text-[#64748B]">{{ $e->jabatan ?: '-' }} · {{ $e->department?->nama_departemen ?? '-' }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $e->status === 'nonaktif' ? 'bg-slate-200 text-[#64748B]' : $statusStyle[$e->status_kepegawaian][1] }}">
                            {{ $e->status === 'nonaktif' ? 'Nonaktif' : Employee::STATUS_KEPEGAWAIAN[$e->status_kepegawaian] }}
                        </span>
                    </header>
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs tabular-nums text-[#64748B]">{{ $e->nik }}</span>
                        @if ($e->jenis_kelamin)
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $genderStyle[$e->jenis_kelamin][1] }}">{{ Employee::GENDER[$e->jenis_kelamin] }}</span>
                        @endif
                    </div>
                    <footer class="flex items-center justify-between gap-2 border-t border-[#E2E8F0] pt-2.5">
                        @if ($has('tracking.index'))
                            <a href="{{ route('tracking.index', ['employee' => $e->id_karyawan]) }}" class="text-[13px] font-semibold text-[#1D4ED8] hover:underline">Track..</a>
                        @else
                            <span class="text-[13px] text-[#64748B]" title="Halaman tracking belum tersedia">Track..</span>
                        @endif
                        <x-row-menu>
                            <a href="{{ route('employees.show', $e) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-700 hover:bg-gray-50">
                                <x-icon name="eye" size="size-4" /> Lihat detail
                            </a>
                            @can('update', $e)
                                <a href="{{ route('employees.edit', $e) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-700 hover:bg-gray-50">
                                    <x-icon name="pencil" size="size-4" /> Edit
                                </a>
                            @endcan
                            @can('toggleStatus', $e)
                                <form method="POST" action="{{ route('employees.status', $e) }}"
                                      @if ($e->status === 'aktif') onsubmit="return confirm('Nonaktifkan {{ e($e->nama_lengkap) }}? Akun login-nya juga tidak akan bisa dipakai.')" @endif>
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $e->status === 'aktif' ? 'nonaktif' : 'aktif' }}">
                                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs {{ $e->status === 'aktif' ? 'text-red-700 hover:bg-red-50' : 'text-green-700 hover:bg-green-50' }}">
                                        <x-icon :name="$e->status === 'aktif' ? 'power' : 'check'" size="size-4" />
                                        {{ $e->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endcan
                        </x-row-menu>
                    </footer>
                </article>
            @empty
                <div class="rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-6 text-center text-sm text-[#64748B]">
                    @if ($activeFilters > 0 || $filters['q'] !== '')
                        Tidak ada karyawan yang cocok dengan filter ini.
                        <a href="{{ route('employees.index') }}" class="font-semibold text-[#1D4ED8] hover:underline">Reset filter</a>
                    @else
                        Belum ada data karyawan.
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="mt-5 hidden overflow-x-auto rounded-lg border border-[#E2E8F0] md:block">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-xs font-semibold text-[#434655]">
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">Employee ID</th>
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">Employee Name</th>
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">Divisi</th>
                        <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Gender</th>
                        <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Lokasi</th>
                        <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                        <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Other</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($rows as $e)
                        <tr class="{{ $e->status === 'nonaktif' ? 'bg-slate-50/70 text-[#64748B]' : 'hover:bg-slate-50/60' }}">
                            <td class="font-mono whitespace-nowrap px-4 py-3 text-xs tabular-nums text-[#434655]">{{ $e->nik }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$e->nama_lengkap" :photo="$e->photo_url" size="size-10" />
                                    <span class="whitespace-nowrap">
                                        <span class="block font-medium text-[#1A1B23]">{{ $e->nama_lengkap }}</span>
                                        <span class="block text-xs text-[#64748B]">{{ $e->jabatan ?: '-' }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-[#434655]">{{ $e->department?->nama_departemen ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                @if ($e->jenis_kelamin)
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium {{ $genderStyle[$e->jenis_kelamin][1] }}">{{ Employee::GENDER[$e->jenis_kelamin] }}</span>
                                @else
                                    <span class="text-[#64748B]">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center text-xs">
                                @if ($has('tracking.index'))
                                    <a href="{{ route('tracking.index', ['employee' => $e->id_karyawan]) }}" class="font-medium text-[#1D4ED8] hover:underline">Track..</a>
                                @else
                                    <span class="text-[#64748B]" title="Halaman tracking belum tersedia">Track..</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex whitespace-nowrap rounded-full px-3 py-1 text-xs font-medium {{ $e->status === 'nonaktif' ? 'bg-slate-200 text-[#64748B]' : $statusStyle[$e->status_kepegawaian][1] }}">
                                    {{ $e->status === 'nonaktif' ? 'Nonaktif' : Employee::STATUS_KEPEGAWAIAN[$e->status_kepegawaian] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-row-menu>
                                    <a href="{{ route('employees.show', $e) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-700 hover:bg-gray-50">
                                        <x-icon name="eye" size="size-4" /> Lihat detail
                                    </a>
                                    @can('update', $e)
                                        <a href="{{ route('employees.edit', $e) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-700 hover:bg-gray-50">
                                            <x-icon name="pencil" size="size-4" /> Edit
                                        </a>
                                    @endcan
                                    @can('toggleStatus', $e)
                                        <form method="POST" action="{{ route('employees.status', $e) }}"
                                              @if ($e->status === 'aktif') onsubmit="return confirm('Nonaktifkan {{ e($e->nama_lengkap) }}? Akun login-nya juga tidak akan bisa dipakai.')" @endif>
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $e->status === 'aktif' ? 'nonaktif' : 'aktif' }}">
                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs {{ $e->status === 'aktif' ? 'text-red-700 hover:bg-red-50' : 'text-green-700 hover:bg-green-50' }}">
                                                <x-icon :name="$e->status === 'aktif' ? 'power' : 'check'" size="size-4" />
                                                {{ $e->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endcan
                                </x-row-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-14 text-center text-sm text-[#64748B]">
                                @if ($activeFilters > 0 || $filters['q'] !== '')
                                    Tidak ada karyawan yang cocok dengan filter ini.
                                    <a href="{{ route('employees.index') }}" class="font-semibold text-[#1D4ED8] hover:underline">Reset filter</a>
                                @else
                                    Belum ada data karyawan.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>

        {{-- Pagination --}}
        <div id="employee-search-pagination" data-live-page-pagination class="mt-4">{{ $rows->onEachSide(1)->links('components.pagination') }}</div>
    </section>
</x-app-layout>
