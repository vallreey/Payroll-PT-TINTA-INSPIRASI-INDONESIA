@php
    use Illuminate\Support\Facades\Route as RouteFacade;

    // Badge status absensi (class ditulis utuh agar terdeteksi Tailwind)
    $badges = [
        'on_time' => ['On-Time',  'border-[#DCFCE7] bg-[#DCFCE7] text-[#15803D]'],
        'late'    => ['Late',     'border-[#FFDAD6] bg-[#FFDAD6] text-[#93000A]'],
        'absent'  => ['Absent',   'border-[#FEF3C7] bg-[#FEF3C7] text-[#92400E]'],
        'leave'   => ['On Leave', 'border-[#DBEAFE] bg-[#DBEAFE] text-[#1E40AF]'],
        'off'     => ['Off',      'border-[#E2E8F0] bg-[#F8FAFC] text-[#64748B]'],
    ];

    $tones = [
        'pink'   => 'bg-[#FCE7F3] text-[#BE185D]',
        'violet' => 'bg-[#EEF2FF] text-[#4338CA]',
        'blue'   => 'bg-[#DBEAFE] text-[#1E40AF]',
        'green'  => 'bg-[#DCFCE7] text-[#15803D]',
    ];

    $has = fn (string $name) => RouteFacade::has($name);
@endphp

<x-app-layout title="Dashboard">

    <x-slot:heading>
        <h1 class="font-display wrap-break-words text-base font-semibold text-[#1A1B23] sm:text-xl lg:text-2xl">Selamat {{ $greeting }}, {{ $user->nama_tampil }} <span aria-hidden="true">👋</span></h1>
        <p class="mt-0.5 text-[10px] text-[#64748B] sm:text-xs">Hari ini {{ $dateLabel }}.</p>
    </x-slot:heading>

    {{-- ================= KARTU STATISTIK (2x2 di mobile) ================= --}}
    <section aria-label="Ringkasan perusahaan" class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <article class="flex flex-col justify-between gap-2.5 rounded-lg border border-[#E2E8F0] bg-white p-3.5 shadow-sm sm:p-5">
                <header class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-display text-[28px] leading-[34px] font-bold tracking-tight tabular-nums text-[#1A1B23] sm:text-3xl">{{ $stat['value'] }}</p>
                        <h2 class="mt-1 truncate text-xs text-[#64748B] sm:text-sm">{{ $stat['label'] }}</h2>
                    </div>
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full sm:size-11 {{ $tones[$stat['tone']] }}">
                        <x-icon :name="$stat['icon']" size="size-4 sm:size-5" />
                    </span>
                </header>
                <div class="flex min-h-7 items-center justify-between gap-1 border-t border-[#E2E8F0] pt-2 text-xs">
                    <p class="flex min-w-0 flex-1 items-center gap-1 {{ ($stat['caption']['trend'] ?? false) ? 'text-[#15803D]' : 'text-[#64748B]' }}">
                        @if ($stat['caption'])
                            @if ($stat['caption']['trend'])
                                <x-icon name="arrow-up" size="size-3.5" class="shrink-0 text-[#15803D]" />
                            @endif
                            <span class="truncate">{{ $stat['caption']['text'] }}</span>
                        @endif
                    </p>
                    @if ($stat['route'] && $has($stat['route']))
                        <a href="{{ route($stat['route']) }}" aria-label="Lihat {{ $stat['label'] }}" class="shrink-0 text-[#64748B] hover:text-[#1D4ED8]">
                            <x-icon name="arrow-right" size="size-4" />
                        </a>
                    @else
                        <x-icon name="arrow-right" size="size-4" class="shrink-0 text-[#CBD5E1]" />
                    @endif
                </div>
            </article>
        @endforeach
    </section>

    <div class="mt-4 grid items-start gap-4 sm:mt-6 sm:gap-6 xl:grid-cols-[1.15fr_1fr]">

        {{-- ================= ATTENDANCE ================= --}}
        <section class="min-w-0 rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="attendance-heading">
            <div class="flex items-center justify-between gap-2">
                <h2 id="attendance-heading" class="font-display text-base font-semibold text-[#1A1B23]">Attendance</h2>
                @if ($has('attendance.index'))
                    <a href="{{ route('attendance.index') }}" aria-label="Buka halaman Absensi"
                       class="inline-flex size-9 items-center justify-center rounded border border-[#E2E8F0] text-[#64748B] hover:bg-slate-50 hover:text-[#1D4ED8] focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                        <x-icon name="external" size="size-4" />
                    </a>
                @else
                    <span aria-disabled="true" title="Halaman absensi belum tersedia"
                          class="inline-flex size-9 cursor-not-allowed items-center justify-center rounded border border-[#E2E8F0] text-slate-300">
                        <x-icon name="external" size="size-4" />
                    </span>
                @endif
            </div>

            {{-- 2x2 Status Summary Strip --}}
            <ul class="mt-3 grid grid-cols-2 gap-2 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-3 text-xs sm:mt-4 sm:flex sm:flex-wrap sm:items-center sm:gap-x-5 sm:gap-y-2 sm:text-sm">
                <li class="flex items-center gap-1.5">
                    <span class="size-2.5 shrink-0 rounded-full bg-[#16A34A]" aria-hidden="true"></span>
                    <strong class="font-semibold tabular-nums text-[#1A1B23]">{{ $summary['on_time'] }}</strong>
                    <span class="text-[#64748B]">On-Time</span>
                </li>
                <li class="flex items-center gap-1.5">
                    <span class="size-2.5 shrink-0 rounded-full bg-[#BA1A1A]" aria-hidden="true"></span>
                    <strong class="font-semibold tabular-nums text-[#1A1B23]">{{ $summary['late'] }}</strong>
                    <span class="text-[#64748B]">Late</span>
                </li>
                <li class="flex items-center gap-1.5">
                    <span class="size-2.5 shrink-0 rounded-full bg-[#D97706]" aria-hidden="true"></span>
                    <strong class="font-semibold tabular-nums text-[#1A1B23]">{{ $summary['absent'] }}</strong>
                    <span class="text-[#64748B]">Absent</span>
                </li>
                <li class="flex items-center gap-1.5">
                    <span class="size-2.5 shrink-0 rounded-full bg-[#2563EB]" aria-hidden="true"></span>
                    <strong class="font-semibold tabular-nums text-[#1A1B23]">{{ $summary['leave'] }}</strong>
                    <span class="text-[#64748B]">On Leave</span>
                </li>
            </ul>

            {{-- Mobile Clean Attendance Rows --}}
            <div class="mt-3 divide-y divide-[#E2E8F0] md:hidden">
                @forelse ($rows as $row)
                    <div class="flex items-center justify-between gap-3 py-3 first:pt-1 last:pb-1">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-avatar :name="$row['name']" :photo="$row['photo']" size="size-9" />
                            <div class="min-w-0">
                                <p class="font-display truncate text-sm font-semibold text-[#1A1B23]">{{ $row['name'] }}</p>
                                <p class="text-xs tabular-nums text-[#64748B]">Check-in: {{ $row['check_in'] ?? '-' }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded border px-2.5 py-1 text-xs font-medium {{ $badges[$row['status']][1] }}">{{ $badges[$row['status']][0] }}</span>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-[#64748B]">Belum ada karyawan yang terdaftar.</p>
                @endforelse
            </div>

            {{-- Desktop Table --}}
            <div class="mt-4 hidden overflow-x-auto rounded-lg border border-[#E2E8F0] md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-xs font-semibold text-[#434655]">
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Employee Name</th>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Status</th>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Check-in</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($rows as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$row['name']" :photo="$row['photo']" size="size-9" />
                                        <span class="font-medium text-[#1A1B23]">{{ $row['name'] }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex whitespace-nowrap rounded border px-2.5 py-0.5 text-xs font-medium {{ $badges[$row['status']][1] }}">{{ $badges[$row['status']][0] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums text-[#1A1B23]">{{ $row['check_in'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-12 text-center text-sm text-[#64748B]">Belum ada karyawan yang terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ================= KOLOM KANAN ================= --}}
        <div class="min-w-0 space-y-4 sm:space-y-6">

            {{-- Notification / Submission / Approval --}}
            <section x-data="{ tab: 'notification' }" class="overflow-hidden rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-label="Notifikasi, pengajuan, dan persetujuan">
                <div role="tablist" class="grid grid-cols-3 gap-1 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-1">
                    @foreach (['notification' => 'Notification', 'submission' => 'Submission', 'approval' => 'Approval'] as $key => $label)
                        @php
                            $badge = match ($key) {
                                'notification' => $unreadTotal,
                                'submission' => $pendingLeaveTotal,
                                default => $approvalTotal,
                            };
                        @endphp
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                                :aria-selected="(tab === '{{ $key }}').toString()"
                                @click="tab = '{{ $key }}'"
                                :class="tab === '{{ $key }}' ? 'bg-white text-[#1D4ED8] shadow-sm font-semibold' : 'text-[#64748B] hover:text-[#1A1B23] font-medium'"
                                class="flex min-h-9 min-w-0 items-center justify-center gap-1 rounded px-1.5 py-1.5 text-xs focus-visible:outline-2 focus-visible:outline-[#1D4ED8] sm:gap-1.5 sm:px-3">
                            <span class="truncate">{{ $label }}</span>
                            @if ($badge > 0)
                                <span class="shrink-0 rounded-full bg-[#1D4ED8] px-1.5 text-[11px] font-semibold leading-5 tabular-nums text-white">{{ $badge }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                {{-- Notification (tbl_notifikasi milik user yang login) --}}
                <div role="tabpanel" id="panel-notification" aria-labelledby="tab-notification" x-show="tab === 'notification'" class="mt-4">
                    <form method="GET" action="{{ route('dashboard') }}" role="search" class="flex items-center gap-2">
                        <div class="relative min-w-0 flex-1">
                            <label for="notification-search" class="sr-only">Cari notifikasi</label>
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]"><x-icon name="search" size="size-4" /></span>
                            <input id="notification-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Search"
                                   class="h-10 w-full rounded border border-[#E2E8F0] bg-white pl-9 pr-3 text-sm text-[#1A1B23] placeholder-[#64748B] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                        </div>
                        <div class="relative w-28 shrink-0 sm:w-36">
                            <label for="notification-type" class="sr-only">Filter jenis notifikasi</label>
                            <select id="notification-type" name="tipe" @change="$el.form.requestSubmit()"
                                    class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs font-medium text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                                <option value="">Filter</option>
                                @foreach (['izin' => 'Izin', 'cuti' => 'Cuti', 'absensi' => 'Absensi', 'gaji' => 'Gaji', 'tracking' => 'Lokasi', 'pengumuman' => 'Pengumuman'] as $value => $label)
                                    <option value="{{ $value }}" @selected($tipe === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
                        </div>
                    </form>

                    <div class="mt-3 min-h-48">
                        @if ($notifications->isNotEmpty())
                            <ul class="divide-y divide-[#E2E8F0]">
                                @foreach ($notifications as $n)
                                    <li class="flex items-start gap-2.5 py-3 first:pt-1 last:pb-0">
                                        <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $n->is_read ? 'bg-[#E2E8F0]' : 'bg-[#2563EB]' }}" aria-hidden="true"></span>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-display text-sm {{ $n->is_read ? 'font-medium text-[#434655]' : 'font-semibold text-[#1A1B23]' }}">
                                                {{ $n->judul }}
                                                @unless ($n->is_read)<span class="sr-only">(belum dibaca)</span>@endunless
                                            </p>
                                            <p class="mt-0.5 line-clamp-2 text-xs text-[#64748B]">{{ $n->pesan }}</p>
                                            <p class="mt-1 text-xs text-[#64748B]">{{ ucfirst($n->tipe) }}, {{ $n->created_at->locale('id')->diffForHumans() }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="flex min-h-48 flex-col items-center justify-center text-center text-xs text-[#64748B]">
                                @if ($search !== '' || $tipe)
                                    <p>No notification matches your search</p>
                                    <a href="{{ route('dashboard') }}" class="mt-1 font-semibold text-[#1D4ED8] hover:underline">Reset</a>
                                @else
                                    <p>There is no notification</p>
                                    <p class="mt-1">at this time</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Submission: pengajuan izin/cuti yang menunggu persetujuan --}}
                <div role="tabpanel" id="panel-submission" aria-labelledby="tab-submission" x-cloak x-show="tab === 'submission'" class="mt-4 min-h-60">
                    @if ($submissions->isNotEmpty())
                        <ul class="divide-y divide-[#E2E8F0]">
                            @foreach ($submissions as $s)
                                <li class="py-3 first:pt-0 last:pb-0">
                                    <p class="font-display text-sm font-semibold text-[#1A1B23]">{{ $s->employee?->nama_lengkap ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-[#64748B]">
                                        {{ ucfirst($s->jenis) }}@if ($s->sub_jenis) ({{ $s->sub_jenis }})@endif,
                                        {{ $s->tanggal_mulai->locale('id')->translatedFormat('j M') }}
                                        @if (! $s->tanggal_mulai->isSameDay($s->tanggal_selesai))
                                            – {{ $s->tanggal_selesai->locale('id')->translatedFormat('j M') }}
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                        @if ($pendingLeaveTotal > $submissions->count())
                            <p class="mt-3 text-xs text-[#64748B]">+{{ $pendingLeaveTotal - $submissions->count() }} pengajuan lainnya menunggu persetujuan.</p>
                        @endif
                    @else
                        <p class="py-16 text-center text-sm text-[#64748B]">There is no submission at this time</p>
                    @endif
                </div>

                {{-- Approval: absensi dan penggajian yang menunggu persetujuan --}}
                <div role="tabpanel" id="panel-approval" aria-labelledby="tab-approval" x-cloak x-show="tab === 'approval'" class="mt-4 min-h-60">
                    @if ($approvals->isNotEmpty())
                        <ul class="divide-y divide-[#E2E8F0]">
                            @foreach ($approvals as $a)
                                <li class="py-3 first:pt-0 last:pb-0">
                                    <p class="font-display text-sm font-semibold text-[#1A1B23]">{{ $a['title'] }}</p>
                                    <p class="mt-0.5 text-xs text-[#64748B]">{{ $a['subtitle'] }}</p>
                                </li>
                            @endforeach
                        </ul>
                        @if ($approvalTotal > $approvals->count())
                            <p class="mt-3 text-xs text-[#64748B]">+{{ $approvalTotal - $approvals->count() }} persetujuan lainnya.</p>
                        @endif
                    @else
                        <p class="py-16 text-center text-sm text-[#64748B]">There is no approval at this time</p>
                    @endif
                </div>
            </section>

            <section class="rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="announcements-heading">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="announcements-heading" class="font-display text-base font-semibold text-[#1A1B23]">Pengumuman</h2>
                    <div class="flex items-center gap-3">
                        @if ($canManageAnnouncements)
                            <a href="{{ route('announcements.index') }}#announcement-form" class="text-sm font-semibold text-[#1D4ED8] hover:underline">Buat</a>
                        @endif
                        <a href="{{ route('announcements.index') }}" class="text-sm font-semibold text-[#1D4ED8] hover:underline">Lihat semua</a>
                    </div>
                </div>
                @if ($announcements->isNotEmpty())
                    <ul class="mt-3 divide-y divide-[#E2E8F0]">
                        @foreach ($announcements as $announcement)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <a href="{{ route('announcements.show', $announcement) }}" class="block rounded focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                                    <p class="font-display text-sm font-semibold text-[#1A1B23]">{{ $announcement->judul }}</p>
                                    <p class="mt-1 line-clamp-2 whitespace-pre-line text-xs text-[#64748B]">{{ $announcement->isi }}</p>
                                    <p class="mt-1 text-xs text-[#64748B]">
                                        {{ $announcement->audienceLabel() }}
                                        · {{ $announcement->created_at->locale('id')->diffForHumans() }}
                                    </p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="py-8 text-center text-sm text-[#64748B]">Belum ada pengumuman.</p>
                @endif
            </section>

            {{-- Leave Schedule: izin/cuti/sakit yang disetujui dan belum berakhir --}}
            <section x-data="{ filter: 'all' }" class="rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="schedule-heading">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="schedule-heading" class="font-display text-base font-semibold tabular-nums text-[#1A1B23]">Leave Schedule ({{ $scheduleTotal }})</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="grid grid-cols-4 gap-1 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-1 text-xs" role="group" aria-label="Filter jenis">
                            @foreach (['all' => 'All', 'cuti' => 'Cuti', 'izin' => 'Izin', 'sakit' => 'Sakit'] as $key => $label)
                                <button type="button" @click="filter = '{{ $key }}'"
                                        :aria-pressed="(filter === '{{ $key }}').toString()"
                                        :class="filter === '{{ $key }}' ? 'bg-[#1D4ED8] text-white font-semibold' : 'text-[#64748B] hover:text-[#1A1B23] font-medium'"
                                        class="rounded px-2 py-1.5 text-center focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">{{ $label }}</button>
                            @endforeach
                        </div>
                        @if ($has('leaves.index'))
                            <a href="{{ route('leaves.index') }}" aria-label="Buka halaman izin dan cuti"
                               class="inline-flex size-9 shrink-0 items-center justify-center rounded border border-[#E2E8F0] bg-white text-[#64748B] hover:bg-slate-50 hover:text-[#1D4ED8] focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                                <x-icon name="calendar" size="size-4" />
                            </a>
                        @else
                            <span aria-disabled="true" title="Halaman izin dan cuti belum tersedia"
                                  class="inline-flex size-9 shrink-0 cursor-default items-center justify-center rounded border border-[#E2E8F0] text-slate-300">
                                <x-icon name="calendar" size="size-4" />
                            </span>
                        @endif
                    </div>
                </div>

                @if ($schedules->isNotEmpty())
                    <ul class="mt-3 space-y-3 sm:mt-4">
                        @foreach ($schedules as $e)
                            <li x-show="filter === 'all' || filter === '{{ $e->jenis }}'"
                                class="flex items-center justify-between gap-3 rounded-md border border-[#1D4ED8] bg-white p-3 sm:p-4">
                                <div class="min-w-0">
                                    <p class="font-display flex items-center gap-1.5 text-sm font-semibold text-[#1A1B23]">
                                        <x-icon name="calendar" size="size-4" class="shrink-0 text-[#64748B]" />
                                        <span class="truncate">{{ $e->employee?->nama_lengkap ?? '-' }}, {{ ucfirst($e->jenis) }}@if ($e->sub_jenis) ({{ $e->sub_jenis }})@endif</span>
                                    </p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs tabular-nums text-[#64748B]">
                                        <span>{{ $e->tanggal_mulai->locale('id')->translatedFormat('j F, Y') }}</span>
                                        @if (! $e->tanggal_mulai->isSameDay($e->tanggal_selesai))
                                            <span aria-hidden="true">–</span>
                                            <span>{{ $e->tanggal_selesai->locale('id')->translatedFormat('j F, Y') }}</span>
                                        @endif
                                        <span aria-hidden="true">·</span>
                                        <span>{{ $e->total_hari }} hari</span>
                                    </p>
                                </div>
                                <x-avatar :name="$e->employee?->nama_lengkap ?? ''" :photo="$e->employee?->photo_url" size="size-9" class="border border-[#1D4ED8]" />
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="py-10 text-center text-sm text-[#64748B]">There is no leave schedule at this time</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
