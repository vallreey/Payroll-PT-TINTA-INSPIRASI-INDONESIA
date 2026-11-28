@php
    $rp = fn ($n) => 'Rp'.number_format((float) $n, 0, ',', '.');
    $badge = [
        'draft' => ['Draft', 'bg-gray-100 text-gray-600'],
        'pending_approval' => ['Diproses', 'bg-blue-50 text-blue-700'],
        'approved' => ['Disetujui', 'bg-indigo-50 text-indigo-700'],
        'rejected' => ['Ditolak', 'bg-red-50 text-red-700'],
        'paid' => ['Selesai', 'bg-green-50 text-green-700'],
    ];
    $mineBadge = [
        'draft' => ['Ready to Claim', 'bg-emerald-50 text-emerald-700'],
        'rejected' => ['Ditolak - ajukan ulang', 'bg-red-50 text-red-700'],
        'pending_approval' => ['Menunggu persetujuan', 'bg-blue-50 text-blue-700'],
        'approved' => ['Disetujui', 'bg-indigo-50 text-indigo-700'],
        'paid' => ['Sudah dibayar', 'bg-green-50 text-green-700'],
    ];
    $change = function (?float $v) {
        if ($v === null) {
            return null;
        }

        return [$v >= 0 ? '↑' : '↓', abs($v).'%', $v >= 0 ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600'];
    };
    $query = request()->query();
    $ratesUnset = (float) config('payroll.pph21_rate') + (float) config('payroll.bpjs_tk_rate') + (float) config('payroll.bpjs_kes_rate') === 0.0;
@endphp

<x-app-layout title="Penggajian">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Penggajian</h1>
        <p class="mt-0.5 text-xs text-gray-700">{{ $user->isApprover() ? 'Kelola data gaji karyawan' : 'Data gaji saya' }}</p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif
    @if ($canGenerate && $ratesUnset)
        <div role="note" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            Tarif PPh21 dan BPJS belum diisi (0%), sehingga potongan tersebut tampil Rp0 di slip. Atur di <code>config/payroll.php</code> / <code>.env</code> sebelum dipakai untuk pembayaran sebenarnya.
        </div>
    @endif

    {{-- Pemilih periode + buat penggajian --}}
    <div class="mb-5 flex flex-wrap items-center justify-end gap-3">
        <form method="GET" action="{{ route('payroll.index') }}" class="flex items-center gap-2">
            <label for="periode" class="sr-only">Periode</label>
            <input id="periode" type="month" name="periode" value="{{ $periodValue }}" @change="$el.form.requestSubmit()"
                   class="h-11 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 shadow-card focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
        </form>
        @if ($canGenerate)
            <form method="POST" action="{{ route('payroll.generate') }}"
                  onsubmit="return confirm('Buat/perbarui draft gaji periode {{ $periodLabel }}? Draft yang sudah ada dihitung ulang; yang sudah diajukan/dibayar tidak diubah.')">
                @csrf
                <input type="hidden" name="periode" value="{{ $periodValue }}">
                <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-lg bg-gradient-to-r from-cyan-500 to-indigo-700 px-4 text-xs font-medium text-white shadow-card hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500">
                    <x-icon name="refresh" size="size-4" /> Buat / Perbarui Penggajian
                </button>
            </form>
        @endif
    </div>

    {{-- ================= Kartu ringkasan ================= --}}
    @if ($summary)
        @php
            $cards = [
                ['Total Payroll', $rp($summary['total']), null, $change($summary['total_change']), 'dari bulan lalu', 'payroll', 'bg-indigo-50 text-indigo-600'],
                ['Total Karyawan', number_format($summary['count']), 'Karyawan', $change($summary['count_change']), 'Aktif menerima gaji', 'employees', 'bg-emerald-50 text-emerald-600'],
                ['Rata Rata Gaji', $rp($summary['average']), null, $change($summary['average_change']), 'Per Karyawan', 'payroll', 'bg-fuchsia-50 text-fuchsia-600'],
            ];
        @endphp
        <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan penggajian {{ $periodLabel }}">
            @foreach ($cards as [$title, $value, $unit, $delta, $caption, $icon, $tone])
                <div class="rounded-2xl bg-white p-5 shadow-card">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-full {{ $tone }}"><x-icon :name="$icon" size="size-5" /></span>
                        <p class="text-sm text-gray-800">{{ $title }}</p>
                    </div>
                    <p class="mt-4 text-lg font-semibold text-gray-900">{{ $value }} @if ($unit)<span class="text-xs font-normal">{{ $unit }}</span>@endif</p>
                    <p class="mt-3 flex items-center gap-2 text-xs text-gray-700">
                        @if ($delta)
                            <span class="rounded-full px-2 py-0.5 {{ $delta[2] }}">{{ $delta[0] }} {{ $delta[1] }}</span>
                        @endif
                        {{ $caption }}
                    </p>
                </div>
            @endforeach
            <div class="rounded-2xl bg-white p-5 shadow-card">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-full bg-amber-50 text-amber-500"><x-icon name="check" size="size-5" /></span>
                    <p class="text-sm text-gray-800">Status Penggajian</p>
                </div>
                <p class="mt-4 text-lg font-semibold text-gray-900">{{ $summary['state'] }}</p>
                <div class="mt-3">
                    <p class="text-[11px] text-gray-500">{{ $summary['paid_percent'] }}% Selesai</p>
                    <div class="mt-1 h-2 overflow-hidden rounded-full bg-amber-100" role="progressbar" aria-valuenow="{{ $summary['paid_percent'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-amber-500" style="width: {{ $summary['paid_percent'] }}%"></div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">

        {{-- ================= Daftar Penggajian ================= --}}
        <section class="min-w-0 rounded-2xl bg-white p-5 shadow-card sm:p-6" aria-labelledby="payroll-heading">
            <h2 id="payroll-heading" class="text-base font-semibold text-gray-900">Daftar Penggajian <span class="text-xs font-normal text-gray-500">· {{ $periodLabel }}</span></h2>

            <form method="GET" action="{{ route('payroll.index') }}" role="search" class="mt-5 flex flex-wrap items-center gap-3">
                <input type="hidden" name="periode" value="{{ $periodValue }}">
                <div class="relative min-w-40 flex-1">
                    <label for="pay-search" class="sr-only">Cari nama atau NIK</label>
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-500"><x-icon name="search" size="size-4" /></span>
                    <input id="pay-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search"
                           class="h-11 w-full rounded-lg border border-gray-300 pl-9 pr-3 text-xs text-gray-700 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>
                @if ($user->isApprover())
                    <div class="relative">
                        <label for="pay-division" class="sr-only">Divisi</label>
                        <select id="pay-division" name="division" @change="$el.form.requestSubmit()"
                                class="h-11 w-36 appearance-none rounded-lg border border-gray-300 bg-white pl-3 pr-9 text-xs text-gray-600 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="">Divisi</option>
                            @foreach ($departments as $d)
                                <option value="{{ $d->id_departemen }}" @selected($filters['division'] === $d->id_departemen)>{{ $d->nama_departemen }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-gray-500"><x-icon name="chevron-down" size="size-4" /></span>
                    </div>
                @endif
                <div class="relative">
                    <label for="pay-status" class="sr-only">Status</label>
                    <select id="pay-status" name="status" @change="$el.form.requestSubmit()"
                            class="h-11 w-36 appearance-none rounded-lg border border-gray-300 bg-white pl-3 pr-9 text-xs text-gray-600 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="">Status</option>
                        @foreach ($badge as $value => [$label])
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-gray-500"><x-icon name="chevron-down" size="size-4" /></span>
                </div>
                <span class="flex h-11 items-center gap-2 rounded-lg border border-gray-200 px-3 text-xs text-gray-500" title="Jumlah filter aktif">
                    <x-icon name="filter" size="size-4" /> {{ $activeFilters }}/{{ $user->isApprover() ? 2 : 1 }}
                </span>
            </form>

            <div class="mobile-table-scroll mt-5 overflow-x-auto rounded-xl border border-gray-100">
                <table class="mobile-card-table w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="bg-slate-100 text-gray-900">
                            <th scope="col" class="rounded-tl-xl px-4 py-3 font-medium whitespace-nowrap">Employee Name</th>
                            <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">Divisi</th>
                            <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">Nominal</th>
                            <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">Status</th>
                            <th scope="col" class="rounded-tr-xl px-4 py-3 text-center font-medium whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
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

            <p class="mt-4 text-xs text-gray-500">Menampilkan {{ $rows->firstItem() ?? 0 }} - {{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }} data</p>
            <div class="mt-4">{{ $rows->onEachSide(1)->links('components.pagination') }}</div>
        </section>

        {{-- ================= Panel kanan ================= --}}
        <div class="space-y-6">
            @if ($user->employee)
                <section class="rounded-2xl bg-white p-5 shadow-card" aria-labelledby="mine-heading">
                    <div class="flex items-center justify-between">
                        <h2 id="mine-heading" class="text-sm font-semibold text-gray-900">Gaji Saya</h2>
                        <a href="{{ route('payroll.history') }}" class="text-xs text-blue-500 hover:underline">Riwayat Gaji</a>
                    </div>

                    @if ($mine)
                        <div class="mt-4 rounded-xl bg-cyan-50 p-4 text-xs text-gray-800">
                            <p>Periode</p>
                            <p class="mt-1 text-sm font-semibold text-gray-900">{{ $periodLabel }}</p>
                            <p class="mt-4">Nominal</p>
                            <p class="mt-1 text-sm font-semibold text-gray-900">{{ $rp($mine->gaji_bersih) }}</p>
                        </div>
                        <p class="mt-4 flex items-center gap-3 text-xs text-gray-800">
                            Status Pengajuan
                            <span class="rounded-md px-2 py-0.5 text-[10px] font-medium {{ $mineBadge[$mine->status][1] }}">{{ $mineBadge[$mine->status][0] }}</span>
                        </p>
                        @if ($mineClaimable)
                            <form method="POST" action="{{ route('payroll.claim', $mine) }}" class="mt-5"
                                  onsubmit="return confirm('Ajukan pengambilan gaji {{ $periodLabel }} ke atasan?')">
                                @csrf
                                <button type="submit" class="w-full rounded-lg bg-cyan-100 px-4 py-3 text-sm font-medium text-teal-700 hover:bg-cyan-200 focus-visible:outline-2 focus-visible:outline-teal-600">Ambil Gaji</button>
                            </form>
                        @elseif (in_array($mine->status, ['draft', 'rejected'], true))
                            <p class="mt-5 rounded-lg bg-gray-50 px-4 py-3 text-center text-xs text-gray-500">Gaji dapat diambil setelah periode berakhir.</p>
                        @endif
                        <a href="{{ route('payroll.show', $mine) }}" class="mt-3 block text-center text-xs text-blue-600 hover:underline">Lihat rincian slip</a>
                    @else
                        <p class="mt-4 rounded-xl bg-gray-50 px-4 py-6 text-center text-xs text-gray-500">Belum ada data gaji Anda untuk {{ $periodLabel }}.</p>
                    @endif
                </section>
            @endif

            <section class="rounded-2xl bg-white p-5 shadow-card" aria-labelledby="activity-heading">
                <h2 id="activity-heading" class="text-sm font-semibold text-gray-900">Aktivitas Baru</h2>
                <ul class="mt-4 space-y-4">
                    @forelse ($activities as $a)
                        <li>
                            <p class="text-xs font-medium text-gray-900">{{ $a['text'] }}</p>
                            <p class="mt-1 text-[11px] text-gray-500">{{ $a['at']->locale('id')->translatedFormat('j M Y - H:i') }}</p>
                        </li>
                    @empty
                        <li class="text-xs text-gray-500">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>
