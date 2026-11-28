@php
    use App\Services\LeaveService;

    $query = request()->query();
    $tabs = ['terbaru' => 'Terbaru', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];
    $jenisOptions = $types->pluck('nama', 'kode')->all();
    $stateLabel = ['pending' => ['Menunggu', 'text-amber-600'], 'approved' => ['Disetujui', 'text-green-600'], 'rejected' => ['Ditolak', 'text-red-600']];
    $dateValue = $filters['date']?->toDateString() ?? '';
    $fmt = fn ($d) => $d->locale('id')->translatedFormat('j F Y');
@endphp

<x-app-layout title="Izin & Cuti">

    <x-slot:heading>
        <h1 class="font-display truncate text-base font-semibold text-[#1A1B23] sm:text-xl lg:text-2xl">Izin &amp; Cuti</h1>
        <p class="mt-0.5 truncate text-xs text-[#64748B]">{{ $isManager ? 'Persetujuan izin atau cuti karyawan' : 'Pengajuan izin dan cuti saya' }}</p>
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

    @if ($canSubmit)
        <div class="mb-4 flex justify-end">
            <a href="{{ route('leaves.create') }}"
               class="inline-flex w-full items-center justify-center gap-2 rounded bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8] sm:w-auto">
                <x-icon name="plus" size="size-4" /> Ajukan Izin / Cuti
            </a>
        </div>
    @endif

    <section class="min-w-0 rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="leave-heading"
             x-data="{ detail: null, rejectUrl: null, rejectName: '' }"
             @keydown.escape.window="detail = null; rejectUrl = null">
        <div class="flex items-center justify-between gap-3">
            <h2 id="leave-heading" class="font-display text-base font-semibold text-[#1A1B23]">{{ $isManager ? 'Persetujuan Izin & Cuti' : 'Riwayat Pengajuan' }}</h2>
            <div class="flex shrink-0 items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1 text-xs font-medium tabular-nums text-[#64748B] lg:hidden" title="Jumlah filter aktif (tanggal, jenis)">
                    <x-icon name="filter" size="size-3.5" /> {{ $activeFilters }}/2
                </span>
                @if ($canManageSettings)
                    <a href="{{ route('settings.leaves.index') }}" title="Pengaturan izin & cuti" aria-label="Pengaturan izin dan cuti"
                       class="inline-flex size-9 shrink-0 items-center justify-center rounded border border-[#E2E8F0] bg-white text-[#64748B] hover:bg-slate-50 hover:text-[#1D4ED8] focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                        <x-icon name="settings" size="size-4" />
                    </a>
                @endif
            </div>
        </div>

        {{-- Tab status --}}
        <nav class="mt-4 grid grid-cols-3 gap-1 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-1 sm:inline-flex" aria-label="Status pengajuan">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('leaves.index', array_merge($query, ['tab' => $key, 'page' => null])) }}"
                   @if ($filters['tab'] === $key) aria-current="page" @endif
                   @class([
                       'rounded px-3 py-2 text-center text-xs font-medium focus-visible:outline-2 focus-visible:outline-[#1D4ED8] sm:px-5',
                       'bg-[#1D4ED8] font-semibold text-white' => $filters['tab'] === $key,
                       'text-[#64748B] hover:text-[#1A1B23]' => $filters['tab'] !== $key,
                   ])>{{ $label }}</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('leaves.index') }}" role="search" class="mt-4 flex flex-col gap-2.5 lg:flex-row lg:flex-wrap lg:items-center lg:gap-3">
            <input type="hidden" name="tab" value="{{ $filters['tab'] }}">

            <span class="hidden h-10 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 text-xs font-medium tabular-nums text-[#64748B] lg:flex" title="Jumlah filter aktif (tanggal, jenis)">
                <x-icon name="filter" size="size-4" /> {{ $activeFilters }}/2
            </span>

            <div class="relative min-w-0 flex-1">
                <label for="leave-search" class="sr-only">Cari nama atau NIK</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]"><x-icon name="search" size="size-4" /></span>
                <input id="leave-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search"
                       class="h-10 w-full rounded border border-[#E2E8F0] bg-white pl-9 pr-3 text-sm text-[#1A1B23] placeholder-[#64748B] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:text-xs">
            </div>

            <div class="grid grid-cols-2 gap-2.5 lg:contents">
                <div class="min-w-0">
                    <label for="leave-date" class="sr-only">Tanggal berlaku</label>
                    <input id="leave-date" type="date" name="date" value="{{ $dateValue }}" @change="$el.form.requestSubmit()"
                           class="h-10 w-full rounded border border-[#E2E8F0] bg-white px-3 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                </div>

                <div class="relative min-w-0">
                    <label for="leave-jenis" class="sr-only">Jenis</label>
                    <select id="leave-jenis" name="jenis" @change="$el.form.requestSubmit()"
                            class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-36">
                        <option value="">Jenis</option>
                        @foreach ($jenisOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['jenis'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-0.5 lg:contents">
                <a href="{{ route('leaves.export.xlsx', $query) }}"
                   class="inline-flex h-10 items-center justify-center gap-1.5 rounded bg-[#DCFCE7] px-3 text-[13px] font-medium text-[#15803D] hover:bg-emerald-200/70 focus-visible:outline-2 focus-visible:outline-[#15803D]">
                    <x-icon name="excel" size="size-4" /> Export Excel
                </a>
                <a href="{{ route('leaves.export.print', $query) }}" target="_blank" rel="noopener"
                   class="inline-flex h-10 items-center justify-center gap-1.5 rounded bg-[#FFDAD6] px-3 text-[13px] font-medium text-[#93000A] hover:bg-red-200/70 focus-visible:outline-2 focus-visible:outline-[#93000A]">
                    <x-icon name="pdf" size="size-4" /> Export PDF
                </a>
            </div>
        </form>

        {{-- Mobile Compact Leave Cards --}}
        <div class="mt-4 flex flex-col gap-3 md:hidden">
            @forelse ($rows as $leave)
                @php
                    $nama = $leave->employee?->nama_lengkap ?? '-';
                    $can = $canApprove[$leave->id_izin] ?? false;
                    $payload = [
                        'name' => $nama,
                        'photo' => $leave->employee?->photo_url,
                        'code' => LeaveService::code($leave),
                        'type' => LeaveService::jenisLabel($leave),
                        'from' => $fmt($leave->tanggal_mulai),
                        'to' => $fmt($leave->tanggal_selesai),
                        'days' => $leave->total_hari,
                        'reason' => $leave->alasan,
                        'requestedAt' => $leave->created_at->locale('id')->translatedFormat('j F Y . H:i'),
                        'state' => $stateLabel[$leave->status][0],
                        'documentUrl' => $leave->dokumen ? route('leaves.document', $leave) : null,
                        'note' => $leave->catatan_approval,
                        'decidedBy' => $leave->approver?->nama_tampil,
                        'canApprove' => $can,
                        'approveUrl' => $can ? route('leaves.approve', $leave) : null,
                        'rejectUrl' => $can ? route('leaves.reject', $leave) : null,
                    ];
                @endphp
                <article class="flex flex-col gap-2.5 rounded-md border border-[#E2E8F0] p-3.5">
                    <header class="flex items-center justify-between gap-2.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-avatar :name="$nama" :photo="$leave->employee?->photo_url" size="size-10" />
                            <div class="min-w-0">
                                <h3 class="font-display truncate text-sm font-semibold text-[#1A1B23]">{{ $nama }}</h3>
                                <p class="truncate text-xs text-[#64748B]">{{ $leave->employee?->department?->nama_departemen ?? '-' }} · <span class="font-mono">{{ LeaveService::code($leave) }}</span></p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1 text-xs font-medium text-[#1A1B23]">{{ LeaveService::jenisLabel($leave) }}</span>
                    </header>
                    <div class="grid grid-cols-2 gap-2 pt-0.5 text-xs">
                        <div>
                            <p class="text-[#64748B]">Mulai</p>
                            <p class="mt-0.5 font-medium tabular-nums text-[#1A1B23]">{{ $leave->tanggal_mulai->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[#64748B]">Selesai</p>
                            <p class="mt-0.5 font-medium tabular-nums text-[#1A1B23]">{{ $leave->tanggal_selesai->format('d/m/Y') }}</p>
                        </div>
                    </div>
                    <footer class="flex items-center justify-between gap-2 border-t border-[#E2E8F0] pt-2.5 text-xs">
                        @if ($leave->dokumen)
                            <a href="{{ route('leaves.document', $leave) }}" target="_blank" rel="noopener" class="font-medium text-[#1D4ED8] hover:underline">Lampiran</a>
                        @else
                            <span class="text-[#64748B]">Lampiran: -</span>
                        @endif
                        <x-row-menu>
                            <button type="button" @click="detail = @js($payload); open = false"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-800 hover:bg-gray-50">
                                <x-icon name="eye" size="size-4" /> Lihat Detail...
                            </button>
                            @if ($can)
                                <form method="POST" action="{{ route('leaves.approve', $leave) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-green-700 hover:bg-green-50">
                                        <x-icon name="check" size="size-4" /> Setujui
                                    </button>
                                </form>
                                <button type="button" @click="rejectUrl = @js(route('leaves.reject', $leave)); rejectName = @js($nama); open = false"
                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-red-700 hover:bg-red-50">
                                    <x-icon name="x" size="size-4" /> Tolak
                                </button>
                            @endif
                        </x-row-menu>
                    </footer>
                </article>
            @empty
                <div class="rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-6 text-center text-sm text-[#64748B]">
                    @if ($activeFilters > 0 || $filters['q'] !== '')
                        Tidak ada pengajuan yang cocok dengan filter ini.
                        <a href="{{ route('leaves.index', ['tab' => $filters['tab']]) }}" class="font-semibold text-[#1D4ED8] hover:underline">Hapus filter</a>
                    @else
                        Belum ada pengajuan {{ strtolower($tabs[$filters['tab']]) }}.
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="mt-5 hidden overflow-x-auto rounded-lg border border-[#E2E8F0] md:block">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-xs font-semibold text-[#434655]">
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">Employee Name</th>
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">Code</th>
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">Effective Date</th>
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">Expired Date</th>
                        <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Bukti</th>
                        <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                        <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Other</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($rows as $leave)
                        @php
                            $nama = $leave->employee?->nama_lengkap ?? '-';
                            $can = $canApprove[$leave->id_izin] ?? false;
                            $payload = [
                                'name' => $nama,
                                'photo' => $leave->employee?->photo_url,
                                'code' => LeaveService::code($leave),
                                'type' => LeaveService::jenisLabel($leave),
                                'from' => $fmt($leave->tanggal_mulai),
                                'to' => $fmt($leave->tanggal_selesai),
                                'days' => $leave->total_hari,
                                'reason' => $leave->alasan,
                                'requestedAt' => $leave->created_at->locale('id')->translatedFormat('j F Y . H:i'),
                                'state' => $stateLabel[$leave->status][0],
                                'documentUrl' => $leave->dokumen ? route('leaves.document', $leave) : null,
                                'note' => $leave->catatan_approval,
                                'decidedBy' => $leave->approver?->nama_tampil,
                                'canApprove' => $can,
                                'approveUrl' => $can ? route('leaves.approve', $leave) : null,
                                'rejectUrl' => $can ? route('leaves.reject', $leave) : null,
                            ];
                        @endphp
                        <tr>
                            <td data-label="Karyawan" class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex"><x-avatar :name="$nama" :photo="$leave->employee?->photo_url" size="size-10" /></span>
                                    <span class="whitespace-nowrap">
                                        <span class="block text-gray-900">{{ $nama }}</span>
                                        <span class="block text-[11px] text-gray-500">{{ $leave->employee?->department?->nama_departemen ?? '-' }}</span>
                                    </span>
                                </div>
                            </td>
                            <td data-label="Kode" class="whitespace-nowrap px-4 py-3 tabular-nums text-gray-700">{{ LeaveService::code($leave) }}</td>
                            <td data-label="Mulai" class="whitespace-nowrap px-4 py-3 tabular-nums text-gray-900">{{ $leave->tanggal_mulai->format('d/m/Y') }}</td>
                            <td data-label="Selesai" class="whitespace-nowrap px-4 py-3 tabular-nums text-gray-900">{{ $leave->tanggal_selesai->format('d/m/Y') }}</td>
                            <td data-label="Lampiran" class="whitespace-nowrap px-4 py-3 text-center text-xs">
                                @if ($leave->dokumen)
                                    <a href="{{ route('leaves.document', $leave) }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline">Lampiran</a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td data-label="Jenis" class="whitespace-nowrap px-4 py-3 text-center text-xs text-gray-900">{{ LeaveService::jenisLabel($leave) }}</td>
                            <td data-label="Aksi" class="px-4 py-3 text-center">
                                <x-row-menu>
                                    <button type="button" @click="detail = @js($payload); open = false"
                                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-gray-800 hover:bg-gray-50">
                                        <x-icon name="eye" size="size-4" /> Lihat Detail...
                                    </button>
                                    @if ($can)
                                        <form method="POST" action="{{ route('leaves.approve', $leave) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-green-700 hover:bg-green-50">
                                                <x-icon name="check" size="size-4" /> Setujui
                                            </button>
                                        </form>
                                        <button type="button" @click="rejectUrl = @js(route('leaves.reject', $leave)); rejectName = @js($nama); open = false"
                                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-red-700 hover:bg-red-50">
                                            <x-icon name="x" size="size-4" /> Tolak
                                        </button>
                                    @endif
                                </x-row-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-14 text-center text-sm text-gray-500">
                                @if ($activeFilters > 0 || $filters['q'] !== '')
                                    Tidak ada pengajuan yang cocok dengan filter ini.
                                    <a href="{{ route('leaves.index', ['tab' => $filters['tab']]) }}" class="font-medium text-blue-600 hover:underline">Hapus filter</a>
                                @else
                                    Belum ada pengajuan {{ strtolower($tabs[$filters['tab']]) }}.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ================= Modal: Detail ================= --}}
        <div x-cloak x-show="detail" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 p-4"
             role="dialog" aria-modal="true" aria-labelledby="detail-title" @click.self="detail = null">
            <div class="max-h-full w-full max-w-lg overflow-y-auto rounded-2xl bg-white shadow-xl" x-show="detail">
                <template x-if="detail">
                    <div>
                        <div class="border-b border-gray-200 px-6 py-4">
                            <h3 id="detail-title" class="text-sm font-semibold text-gray-900">Detail Permintaan <span x-text="detail.type"></span></h3>
                        </div>
                        <div class="space-y-5 px-6 py-5 text-sm">
                            <div class="flex items-center gap-3">
                                <template x-if="detail.photo"><img :src="detail.photo" alt="" class="size-12 rounded-full object-cover"></template>
                                <template x-if="!detail.photo"><span class="flex size-12 items-center justify-center rounded-full bg-sky-100 text-sm font-medium text-sky-700" x-text="detail.name.charAt(0).toUpperCase()"></span></template>
                                <div>
                                    <p class="font-medium text-gray-900" x-text="detail.name"></p>
                                    <p class="text-xs text-gray-500">Permintaan pada <span x-text="detail.requestedAt"></span></p>
                                </div>
                            </div>
                            <dl class="grid grid-cols-2 gap-4 text-xs sm:grid-cols-3">
                                <div><dt class="text-gray-400">Type</dt><dd class="mt-1 font-medium text-gray-900" x-text="detail.type"></dd></div>
                                <div><dt class="text-gray-400">Tanggal</dt><dd class="mt-1 font-medium text-gray-900"><span x-text="detail.from"></span><template x-if="detail.from !== detail.to"><span> - <span x-text="detail.to"></span></span></template></dd></div>
                                <div><dt class="text-gray-400">Total hari kerja</dt><dd class="mt-1 font-medium text-gray-900" x-text="detail.days + ' hari'"></dd></div>
                            </dl>
                            <div>
                                <p class="text-xs text-gray-400">Deskripsi</p>
                                <p class="mt-1 whitespace-pre-line break-words text-gray-900" x-text="detail.reason"></p>
                            </div>
                            <template x-if="detail.documentUrl">
                                <div>
                                    <p class="text-xs text-gray-400">Lampiran</p>
                                    <a :href="detail.documentUrl" target="_blank" rel="noopener"
                                       class="mt-1 inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs text-blue-600 hover:bg-blue-50">
                                        <x-icon name="documents" size="size-4" /> Buka lampiran
                                    </a>
                                </div>
                            </template>
                            <template x-if="detail.note">
                                <div class="rounded-lg bg-gray-50 p-3 text-xs">
                                    <p class="text-gray-400">Catatan <span x-show="detail.decidedBy">dari <span x-text="detail.decidedBy"></span></span></p>
                                    <p class="mt-1 whitespace-pre-line break-words text-gray-900" x-text="detail.note"></p>
                                </div>
                            </template>
                            <p class="text-xs text-gray-500">Status: <span class="font-medium text-gray-900" x-text="detail.state"></span></p>
                        </div>
                        <div class="flex justify-center gap-4 border-t border-gray-200 px-6 py-4">
                            <template x-if="detail.canApprove">
                                <div class="flex gap-4">
                                    <button type="button" @click="rejectUrl = detail.rejectUrl; rejectName = detail.name; detail = null"
                                            class="rounded-lg border border-gray-300 bg-white px-8 py-2.5 text-sm text-gray-900 shadow-card hover:bg-gray-50">Tolak</button>
                                    <form method="POST" :action="detail.approveUrl">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="rounded-lg bg-gradient-to-r from-cyan-500 to-indigo-700 px-8 py-2.5 text-sm font-medium text-white shadow-card hover:opacity-90">Setujui</button>
                                    </form>
                                </div>
                            </template>
                            <button type="button" x-show="!detail.canApprove" @click="detail = null"
                                    class="rounded-lg border border-gray-300 bg-white px-8 py-2.5 text-sm text-gray-900 shadow-card hover:bg-gray-50">Tutup</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- ================= Modal: Alasan penolakan ================= --}}
        <div x-cloak x-show="rejectUrl" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 p-4"
             role="dialog" aria-modal="true" aria-labelledby="reject-title" @click.self="rejectUrl = null">
            <form method="POST" :action="rejectUrl" class="w-full max-w-md rounded-2xl bg-white shadow-xl" x-show="rejectUrl">
                @csrf @method('PATCH')
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 id="reject-title" class="text-sm font-semibold text-gray-900">Tolak Permintaan <span x-text="rejectName"></span></h3>
                </div>
                <div class="px-6 py-5 text-sm">
                    <label for="reject-note" class="font-medium text-gray-900">Masukkan alasan penolakan Anda di bawah ini</label>
                    <p class="mt-2 text-xs text-gray-600">Karyawan akan diberi tahu tentang alasan ini dan status permintaan akan diperbarui menjadi Ditolak.</p>
                    <textarea id="reject-note" name="catatan" rows="4" required minlength="3" maxlength="500" placeholder="Ketik disini..."
                              class="mt-3 w-full rounded-lg border border-gray-300 p-3 text-xs text-gray-700 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"></textarea>
                </div>
                <div class="flex justify-center gap-4 border-t border-gray-200 px-6 py-4">
                    <button type="button" @click="rejectUrl = null" class="rounded-lg border border-gray-300 bg-white px-8 py-2.5 text-sm text-gray-900 shadow-card hover:bg-gray-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-gradient-to-r from-cyan-500 to-indigo-700 px-8 py-2.5 text-sm font-medium text-white shadow-card hover:opacity-90">Konfirmasi</button>
                </div>
            </form>
        </div>
    </section>

    <div class="mt-6">{{ $rows->onEachSide(1)->links('components.pagination') }}</div>
</x-app-layout>
