@php
    $rp = fn ($n) => 'Rp'.number_format((float) $n, 0, ',', '.');
    $badge = [
        'draft' => ['Draft', 'border-[#E2E8F0] bg-[#F8FAFC] text-[#64748B]'],
        'pending_approval' => ['Diproses', 'border-[#DBEAFE] bg-[#DBEAFE] text-[#1E40AF]'],
        'approved' => ['Disetujui', 'border-[#EEF2FF] bg-[#EEF2FF] text-[#4338CA]'],
        'rejected' => ['Ditolak', 'border-[#FFDAD6] bg-[#FFDAD6] text-[#93000A]'],
        'paid' => ['Selesai', 'border-[#DCFCE7] bg-[#DCFCE7] text-[#15803D]'],
    ];
    $mineBadge = [
        'draft' => ['Ready to Claim', 'bg-[#DCFCE7] text-[#15803D]'],
        'rejected' => ['Ditolak - ajukan ulang', 'bg-[#FFDAD6] text-[#93000A]'],
        'pending_approval' => ['Menunggu persetujuan', 'bg-[#DBEAFE] text-[#1E40AF]'],
        'approved' => ['Disetujui', 'bg-[#EEF2FF] text-[#4338CA]'],
        'paid' => ['Sudah dibayar', 'bg-[#DCFCE7] text-[#15803D]'],
    ];
    $change = function (?float $v) {
        if ($v === null) {
            return null;
        }

        return [$v >= 0 ? '↑' : '↓', abs($v).'%', $v >= 0 ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FFDAD6] text-[#93000A]'];
    };
    $query = request()->query();
@endphp

<x-app-layout title="Penggajian">

    <x-slot:heading>
        <h1 class="font-display truncate text-base font-semibold text-[#1A1B23] sm:text-xl lg:text-2xl">Penggajian</h1>
        <p class="mt-0.5 truncate text-xs text-[#64748B]">{{ $user->hasPermission('payroll.approve') ? 'Kelola data gaji karyawan' : 'Data gaji saya' }}</p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-lg border border-[#DCFCE7] bg-[#DCFCE7] px-4 py-3 text-sm text-[#15803D]">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-4 rounded-lg border border-[#FFDAD6] bg-[#FFDAD6] px-4 py-3 text-sm text-[#93000A]">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-lg border border-[#FFDAD6] bg-[#FFDAD6] px-4 py-3 text-sm text-[#93000A]">{{ $errors->first() }}</div>
    @endif
    {{-- Pemilih periode + buat penggajian --}}
    <div class="mb-4 flex flex-col gap-2.5 sm:mb-5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end">
        <form method="GET" action="{{ route('payroll.index') }}" class="flex w-full items-center gap-2 sm:w-auto">
            <label for="periode" class="sr-only">Periode</label>
            <input id="periode" type="month" name="periode" value="{{ $periodValue }}" @change="$el.form.requestSubmit()"
                   class="h-10 w-full rounded border border-[#E2E8F0] bg-white px-3 text-sm font-medium text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] sm:w-auto sm:text-xs">
        </form>
        <a href="{{ route('payroll.export.xlsx', array_merge($query, ['periode' => $periodValue])) }}"
           class="inline-flex h-10 w-full items-center justify-center gap-2 rounded border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#334155] hover:bg-slate-50 sm:w-auto sm:text-xs">
            <x-icon name="download" size="size-4" /> Excel
        </a>
        <a href="{{ route('payroll.export.print', array_merge($query, ['periode' => $periodValue])) }}" target="_blank"
           class="inline-flex h-10 w-full items-center justify-center gap-2 rounded border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#334155] hover:bg-slate-50 sm:w-auto sm:text-xs">
            <x-icon name="printer" size="size-4" /> PDF
        </a>
        @if ($canGenerate)
            <form method="POST" action="{{ route('payroll.generate') }}" class="w-full sm:w-auto"
                  onsubmit="return confirm('Buat/perbarui draft gaji periode {{ $periodLabel }}? Draft yang sudah ada dihitung ulang; yang sudah diajukan/dibayar tidak diubah.')">
                @csrf
                <input type="hidden" name="periode" value="{{ $periodValue }}">
                <button type="submit" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded bg-[#1D4ED8] px-4 text-sm font-semibold text-white shadow-sm hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8] sm:w-auto sm:text-xs">
                    <x-icon name="refresh" size="size-4" /> Buat / Perbarui Penggajian
                </button>
            </form>
        @endif
    </div>

    {{-- ================= Kartu ringkasan (2x2 di mobile) ================= --}}
    @if ($summary)
        @php
            $cards = [
                ['Total Payroll', $rp($summary['total']), null, $change($summary['total_change']), 'bln lalu', 'payroll', 'bg-[#EEF2FF] text-[#4338CA]'],
                ['Total Karyawan', number_format($summary['count']), 'Karyawan', $change($summary['count_change']), 'Aktif', 'employees', 'bg-[#DCFCE7] text-[#15803D]'],
                ['Rata Rata Gaji', $rp($summary['average']), null, $change($summary['average_change']), '/ org', 'payroll', 'bg-[#FCE7F3] text-[#BE185D]'],
            ];
        @endphp
        <section class="mb-4 grid grid-cols-2 gap-3 sm:mb-6 sm:gap-5 xl:grid-cols-4" aria-label="Ringkasan penggajian {{ $periodLabel }}">
            @foreach ($cards as [$title, $value, $unit, $delta, $caption, $icon, $tone])
                <article class="flex flex-col justify-between gap-2 rounded-lg border border-[#E2E8F0] bg-white p-3.5 shadow-sm sm:p-5">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full {{ $tone }}"><x-icon :name="$icon" size="size-4" /></span>
                        <p class="truncate text-xs text-[#64748B] sm:text-sm">{{ $title }}</p>
                    </div>
                    <p class="font-display text-base font-semibold tabular-nums text-[#1A1B23] sm:text-lg">{{ $value }} @if ($unit)<span class="text-xs font-medium">{{ $unit }}</span>@endif</p>
                    <div class="flex flex-wrap items-center gap-1 text-xs">
                        @if ($delta)
                            <span class="rounded px-1.5 py-0.5 font-medium tabular-nums {{ $delta[2] }}">{{ $delta[0] }} {{ $delta[1] }}</span>
                        @endif
                        <span class="text-[#64748B]">{{ $caption }}</span>
                    </div>
                </article>
            @endforeach
            <article class="flex flex-col justify-between gap-2 rounded-lg border border-[#E2E8F0] bg-white p-3.5 shadow-sm sm:p-5">
                <div class="flex items-center gap-2">
                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-[#FEF3C7] text-[#92400E]"><x-icon name="check" size="size-4" /></span>
                    <p class="truncate text-xs text-[#64748B] sm:text-sm">Status Gaji</p>
                </div>
                <p class="font-display text-base font-semibold text-[#1A1B23] sm:text-lg">{{ $summary['state'] }}</p>
                <div class="flex flex-col gap-1">
                    <p class="text-xs tabular-nums text-[#64748B]">{{ $summary['paid_percent'] }}% Selesai</p>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#FEF3C7]" role="progressbar" aria-valuenow="{{ $summary['paid_percent'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-[#D97706]" style="width: {{ max(6, $summary['paid_percent']) }}%"></div>
                    </div>
                </div>
            </article>
        </section>
    @endif

    <div class="grid items-start gap-4 sm:gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">

        {{-- ================= Daftar Penggajian ================= --}}
        <section class="min-w-0 rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="payroll-heading">
            <div class="flex items-center justify-between gap-2">
                <h2 id="payroll-heading" class="font-display truncate text-base font-semibold text-[#1A1B23]">Daftar Penggajian <span class="text-xs font-normal text-[#64748B]">· {{ $periodLabel }}</span></h2>
                <span class="inline-flex shrink-0 items-center gap-1 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1 text-xs font-medium tabular-nums text-[#64748B] lg:hidden" title="Jumlah filter aktif">
                    <x-icon name="filter" size="size-3.5" /> {{ $activeFilters }}/{{ $user->hasPermission('payroll.approve') ? 2 : 1 }}
                </span>
            </div>

            <form method="GET" action="{{ route('payroll.index') }}" role="search" class="mt-4 flex flex-col gap-2.5 lg:flex-row lg:flex-wrap lg:items-center lg:gap-3">
                <input type="hidden" name="periode" value="{{ $periodValue }}">
                <div class="relative min-w-0 flex-1">
                    <label for="pay-search" class="sr-only">Cari nama atau NIK</label>
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]"><x-icon name="search" size="size-4" /></span>
                    <input id="pay-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search"
                           class="h-10 w-full rounded border border-[#E2E8F0] bg-white pl-9 pr-3 text-sm text-[#1A1B23] placeholder-[#64748B] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:text-xs">
                </div>
                <div class="grid {{ $user->hasPermission('payroll.approve') ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5 lg:contents">
                    @if ($user->hasPermission('payroll.approve'))
                        <div class="relative min-w-0">
                            <label for="pay-division" class="sr-only">Divisi</label>
                            <select id="pay-division" name="division" @change="$el.form.requestSubmit()"
                                    class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-36">
                                <option value="">Divisi</option>
                                @foreach ($departments as $d)
                                    <option value="{{ $d->id_departemen }}" @selected($filters['division'] === $d->id_departemen)>{{ $d->nama_departemen }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
                        </div>
                    @endif
                    <div class="relative min-w-0">
                        <label for="pay-status" class="sr-only">Status</label>
                        <select id="pay-status" name="status" @change="$el.form.requestSubmit()"
                                class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-36">
                            <option value="">Status</option>
                            @foreach ($badge as $value => [$label])
                                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
                    </div>
                </div>
                <span class="hidden h-10 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 text-xs font-medium tabular-nums text-[#64748B] lg:flex" title="Jumlah filter aktif">
                    <x-icon name="filter" size="size-4" /> {{ $activeFilters }}/{{ $user->hasPermission('payroll.approve') ? 2 : 1 }}
                </span>
            </form>

            {{-- Mobile Compact Payroll Rows --}}
            <div class="mt-4 divide-y divide-[#E2E8F0] md:hidden">
                @forelse ($rows as $p)
                    @php
                        $nama = $p->employee?->nama_lengkap ?? '-';
                        $perm = $permissions[$p->id_penggajian] ?? ['approve' => false, 'pay' => false];
                    @endphp
                    <article class="flex items-center justify-between gap-2.5 py-3 first:pt-1 last:pb-1">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-avatar :name="$nama" :photo="$p->employee?->photo_url" size="size-10" />
                            <div class="min-w-0">
                                <h3 class="font-display truncate text-sm font-semibold text-[#1A1B23]">{{ $nama }}</h3>
                                <p class="truncate text-xs text-[#64748B]">{{ $p->employee?->department?->nama_departemen ?? '-' }} · <span class="tabular-nums text-[#1A1B23]">{{ $rp($p->gaji_bersih) }}</span></p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <span class="rounded border px-2 py-1 text-xs font-medium {{ $badge[$p->status][1] }}">{{ $badge[$p->status][0] }}</span>
                            <a href="{{ route('payroll.show', $p) }}" aria-label="Lihat slip gaji {{ $nama }}"
                               class="inline-flex size-9 items-center justify-center rounded border border-[#1D4ED8] text-[#1D4ED8] hover:bg-[#EFF6FF] focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                                <x-icon name="eye" size="size-4" />
                            </a>
                            @if ($perm['approve'] || $perm['pay'])
                                <x-row-menu :icon-only="true" label="Aksi untuk {{ $nama }}">
                                    @if ($perm['approve'])
                                        <form method="POST" action="{{ route('payroll.approve', $p) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-green-700 hover:bg-green-50"><x-icon name="check" size="size-4" /> Setujui</button>
                                        </form>
                                        <a href="{{ route('payroll.show', $p) }}#tolak" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-red-700 hover:bg-red-50"><x-icon name="x" size="size-4" /> Tolak...</a>
                                    @endif
                                    @if ($perm['pay'])
                                        <form method="POST" action="{{ route('payroll.pay', $p) }}" onsubmit="return confirm('Tandai gaji {{ e($nama) }} sebagai sudah dibayar?')">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-800 hover:bg-gray-50"><x-icon name="payroll" size="size-4" /> Tandai dibayar</button>
                                        </form>
                                    @endif
                                </x-row-menu>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-6 text-center text-sm text-[#64748B]">
                        @if ($activeFilters > 0 || $filters['q'] !== '')
                            Tidak ada data yang cocok dengan filter ini.
                            <a href="{{ route('payroll.index', ['periode' => $periodValue]) }}" class="font-semibold text-[#1D4ED8] hover:underline">Hapus filter</a>
                        @else
                            Belum ada data penggajian untuk {{ $periodLabel }}.
                            @if ($canGenerate) Klik “Buat / Perbarui Penggajian” untuk membuatnya. @endif
                        @endif
                    </div>
                @endforelse
            </div>

            {{-- Desktop Table --}}
            <div class="mt-5 hidden overflow-x-auto rounded-lg border border-[#E2E8F0] md:block">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-xs font-semibold text-[#434655]">
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Employee Name</th>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Divisi</th>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Nominal</th>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Status</th>
                            <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($rows as $p)
                            @php
                                $nama = $p->employee?->nama_lengkap ?? '-';
                                $perm = $permissions[$p->id_penggajian] ?? ['approve' => false, 'pay' => false];
                            @endphp
                            <tr>
                                <td data-label="Karyawan" class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex"><x-avatar :name="$nama" :photo="$p->employee?->photo_url" size="size-10" /></span>
                                        <span class="whitespace-nowrap text-gray-900">{{ $nama }}</span>
                                    </div>
                                </td>
                                <td data-label="Divisi" class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $p->employee?->department?->nama_departemen ?? '-' }}</td>
                                <td data-label="Nominal" class="whitespace-nowrap px-4 py-3 tabular-nums text-gray-900">{{ $rp($p->gaji_bersih) }}</td>
                                <td data-label="Status" class="px-4 py-3"><span class="inline-flex whitespace-nowrap rounded-md px-3 py-1 text-[11px] font-medium {{ $badge[$p->status][1] }}">{{ $badge[$p->status][0] }}</span></td>
                                <td data-label="Aksi" class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('payroll.show', $p) }}" aria-label="Lihat slip gaji {{ $nama }}"
                                           class="flex size-9 items-center justify-center rounded-lg border border-blue-600 text-gray-800 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-500">
                                            <x-icon name="eye" size="size-4" />
                                        </a>
                                        @if ($perm['approve'] || $perm['pay'])
                                            <x-row-menu :icon-only="true" label="Aksi untuk {{ $nama }}">
                                                @if ($perm['approve'])
                                                    <form method="POST" action="{{ route('payroll.approve', $p) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-green-700 hover:bg-green-50"><x-icon name="check" size="size-4" /> Setujui</button>
                                                    </form>
                                                    <a href="{{ route('payroll.show', $p) }}#tolak" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-red-700 hover:bg-red-50"><x-icon name="x" size="size-4" /> Tolak...</a>
                                                @endif
                                                @if ($perm['pay'])
                                                    <form method="POST" action="{{ route('payroll.pay', $p) }}" onsubmit="return confirm('Tandai gaji {{ e($nama) }} sebagai sudah dibayar?')">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-800 hover:bg-gray-50"><x-icon name="payroll" size="size-4" /> Tandai dibayar</button>
                                                    </form>
                                                @endif
                                            </x-row-menu>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-14 text-center text-sm text-gray-500">
                                    @if ($activeFilters > 0 || $filters['q'] !== '')
                                        Tidak ada data yang cocok dengan filter ini.
                                        <a href="{{ route('payroll.index', ['periode' => $periodValue]) }}" class="font-medium text-blue-600 hover:underline">Hapus filter</a>
                                    @else
                                        Belum ada data penggajian untuk {{ $periodLabel }}.
                                        @if ($canGenerate) Klik “Buat / Perbarui Penggajian” untuk membuatnya. @endif
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-col items-center gap-2 border-t border-[#E2E8F0] pt-4 text-center">
                <p class="text-xs tabular-nums text-[#64748B]">Menampilkan {{ $rows->firstItem() ?? 0 }} - {{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }} data</p>
                {{ $rows->onEachSide(1)->links('components.pagination') }}
            </div>
        </section>

        {{-- ================= Panel kanan ================= --}}
        <div class="space-y-4 sm:space-y-6">
            @if ($user->employee)
                <section class="rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="mine-heading">
                    <div class="flex items-center justify-between">
                        <h2 id="mine-heading" class="font-display text-base font-semibold text-[#1A1B23]">Gaji Saya</h2>
                        <a href="{{ route('payroll.history') }}" class="text-xs font-medium text-[#1D4ED8] hover:underline">Riwayat Gaji</a>
                    </div>

                    @if ($mine)
                        <div class="mt-4 rounded-md border border-[#E2E8F0] bg-[#EFF6FF] p-4 text-xs text-[#1A1B23]">
                            <p class="text-[#64748B]">Periode</p>
                            <p class="font-display mt-1 text-sm font-semibold text-[#1A1B23]">{{ $periodLabel }}</p>
                            <p class="mt-4 text-[#64748B]">Nominal</p>
                            <p class="font-display mt-1 text-sm font-semibold tabular-nums text-[#1A1B23]">{{ $rp($mine->gaji_bersih) }}</p>
                        </div>
                        <p class="mt-4 flex items-center justify-between gap-3 text-xs text-[#1A1B23]">
                            <span class="text-[#64748B]">Status Pengajuan</span>
                            <span class="rounded px-2 py-0.5 text-xs font-medium {{ $mineBadge[$mine->status][1] }}">{{ $mineBadge[$mine->status][0] }}</span>
                        </p>
                        @if ($mineClaimable)
                            <form method="POST" action="{{ route('payroll.claim', $mine) }}" class="mt-4"
                                  onsubmit="return confirm('Ajukan pengambilan gaji {{ $periodLabel }} ke atasan?')">
                                @csrf
                                <button type="submit" class="w-full rounded bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">Ambil Gaji</button>
                            </form>
                        @elseif (in_array($mine->status, ['draft', 'rejected'], true))
                            <p class="mt-4 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-3 text-center text-xs text-[#64748B]">Gaji dapat diambil setelah periode berakhir.</p>
                        @endif
                        <a href="{{ route('payroll.show', $mine) }}" class="mt-3 block text-center text-xs font-medium text-[#1D4ED8] hover:underline">Lihat rincian slip</a>
                    @else
                        <p class="mt-4 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-6 text-center text-xs text-[#64748B]">Belum ada data gaji Anda untuk {{ $periodLabel }}.</p>
                    @endif
                </section>
            @endif

            <section class="rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="activity-heading">
                <h2 id="activity-heading" class="font-display text-base font-semibold text-[#1A1B23]">Aktivitas Baru</h2>
                <ul class="mt-3 divide-y divide-[#E2E8F0]">
                    @forelse ($activities as $a)
                        <li class="py-3 first:pt-1 last:pb-0">
                            <p class="font-display text-sm font-medium text-[#1A1B23]">{{ $a['text'] }}</p>
                            <p class="mt-1 text-xs tabular-nums text-[#64748B]">{{ $a['at']->locale('id')->translatedFormat('j M Y · H:i') }}</p>
                        </li>
                    @empty
                        <li class="py-4 text-center text-xs text-[#64748B]">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>
