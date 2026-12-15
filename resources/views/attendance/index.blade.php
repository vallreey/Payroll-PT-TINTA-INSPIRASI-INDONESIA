@php
    use Illuminate\Support\Facades\Route as RouteFacade;

    $has = fn (string $name) => RouteFacade::has($name);
    $time = fn (?string $t) => $t ? substr(str_replace(':', '.', $t), 0, 5) : '-';
    $query = $exportQuery;
    $validCoordinates = static fn (mixed $latitude, mixed $longitude): bool => is_numeric($latitude)
        && is_numeric($longitude)
        && (float) $latitude >= -90
        && (float) $latitude <= 90
        && (float) $longitude >= -180
        && (float) $longitude <= 180;
    $openStreetMapLocation = static function (mixed $latitude, mixed $longitude) use ($validCoordinates): ?array {
        if (! $validCoordinates($latitude, $longitude)) {
            return null;
        }

        $latitude = number_format((float) $latitude, 7, '.', '');
        $longitude = number_format((float) $longitude, 7, '.', '');

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'link' => 'https://www.openstreetmap.org/?mlat='.$latitude.'&mlon='.$longitude.'#map=17/'.$latitude.'/'.$longitude,
            'coordinates' => $latitude.', '.$longitude,
        ];
    };

    $statusBadge = [
        'hadir' => ['On-Time', 'border-green-500 bg-green-50 text-green-600'],
        'terlambat' => ['Late', 'border-red-500 bg-red-50 text-red-600'],
        'alpha' => ['Absent', 'border-amber-400 bg-amber-50 text-amber-500'],
    ];

    $statusOptions = [
        'on_time' => 'On-Time',
        'late' => 'Late',
        'pending' => 'Menunggu persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    $dateValue = $filters['date']?->toDateString() ?? '';
    $showDateColumn = $filters['date'] === null;
@endphp

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        .attendance-evidence-map { height: 224px; }
    </style>
@endpush
@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@endpush

<x-app-layout title="Absensi">

    <x-slot:heading>
        <h1 class="font-display truncate text-base font-semibold text-[#1A1B23] sm:text-xl lg:text-2xl">Absensi</h1>
        <p class="mt-0.5 truncate text-xs text-[#64748B]">{{ $isManager ? 'Rekap kehadiran karyawan' : 'Riwayat kehadiran saya' }}</p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-lg border border-[#DCFCE7] bg-[#DCFCE7] px-4 py-3 text-sm text-[#15803D]">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-4 rounded-lg border border-[#FFDAD6] bg-[#FFDAD6] px-4 py-3 text-sm text-[#93000A]">{{ session('error') }}</div>
    @endif
    @if (session('success'))
        <div role="status" class="mb-4 rounded-lg border border-[#DCFCE7] bg-[#DCFCE7] px-4 py-3 text-sm text-[#15803D]">{{ session('success') }}</div>
    @endif

    @if ($canRecord)
        <div class="mb-4 flex justify-end">
            <a href="{{ route('attendance.record') }}"
               class="inline-flex w-full items-center justify-center gap-2 rounded bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8] sm:w-auto">
                <x-icon name="camera" size="size-4" /> Catat Absensi
            </a>
        </div>
    @endif

    {{-- ================= KEHADIRAN (ringkasan) ================= --}}
    @if ($summary)
        <section class="rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="presence-heading">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="presence-heading" class="font-display text-base font-semibold text-[#1A1B23]">Kehadiran</h2>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-[#64748B]">{{ $summaryDate->locale('id')->translatedFormat('l, j F Y') }}</span>
                        @unless ($summary['working_day'])
                            <span class="rounded border border-[#E2E8F0] bg-[#F8FAFC] px-2 py-0.5 text-xs font-medium text-[#64748B]">Bukan hari kerja</span>
                        @endunless
                    </div>
                </div>
                @if ($has('reports.index'))
                    <a href="{{ route('reports.index') }}" aria-label="Buka laporan"
                       class="inline-flex size-9 shrink-0 items-center justify-center rounded border border-[#E2E8F0] text-[#64748B] hover:bg-slate-50 hover:text-[#1D4ED8] focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                        <x-icon name="external" size="size-4" />
                    </a>
                @else
                    <span aria-disabled="true" title="Halaman laporan belum tersedia"
                          class="inline-flex size-9 shrink-0 cursor-default items-center justify-center rounded border border-[#E2E8F0] text-slate-300">
                        <x-icon name="external" size="size-4" />
                    </span>
                @endif
            </div>

            @php
                $groups = [
                    'Present' => [['On Time', $summary['present']['on_time']], ['Early Clock In', $summary['present']['early']], ['Late Clock In', $summary['present']['late']]],
                    'Absent' => [['Leaved', $summary['absent']['leaved']], ['No Clock In', $summary['absent']['no_clock_in']], ['No Clock out', $summary['absent']['no_clock_out']]],
                    'Away' => [['Day Off', $summary['away']['day_off']], ['Time Off', $summary['away']['time_off']]],
                ];
            @endphp
            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-[1.5fr_1.5fr_1fr]">
                @foreach ($groups as $group => $items)
                    <div class="rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-3.5 sm:p-4">
                        <p class="text-[13px] font-medium text-[#1A1B23]">{{ $group }}</p>
                        <dl class="mt-3 grid {{ count($items) === 2 ? 'grid-cols-2' : 'grid-cols-3' }} gap-2">
                            @foreach ($items as [$label, $count])
                                <div>
                                    <dd class="font-display text-xl font-bold tabular-nums text-[#1D4ED8]">{{ $count }}</dd>
                                    <dt class="mt-0.5 text-xs text-[#64748B]">{{ $label }}</dt>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= PERSETUJUAN ABSENSI ================= --}}
    <section x-data="{
                 evidenceOpen: false,
                 evidence: null,
                 evidenceMaps: [],
                 mapError: '',
                 openEvidence(detail) {
                     this.clearEvidenceMaps();
                     this.evidence = detail;
                     this.evidenceOpen = true;
                     this.$nextTick(() => this.initializeEvidenceMaps());
                 },
                 closeEvidence() {
                     this.evidenceOpen = false;
                     this.clearEvidenceMaps();
                     this.evidence = null;
                 },
                 clearEvidenceMaps() {
                     this.evidenceMaps.forEach((map) => map.remove());
                     this.evidenceMaps = [];
                     this.mapError = '';
                 },
                 initializeEvidenceMaps() {
                     if (!window.L) {
                         this.mapError = 'Peta OpenStreetMap tidak dapat dimuat.';
                         return;
                     }

                     ['checkIn', 'checkOut'].forEach((key) => {
                         const location = this.evidence?.[key];
                         const element = this.$refs[key + 'Map'];
                         if (!location?.latitude || !location?.longitude || !element) {
                             return;
                         }

                         const point = [Number(location.latitude), Number(location.longitude)];
                         if (!point.every(Number.isFinite) || Math.abs(point[0]) > 90 || Math.abs(point[1]) > 180) {
                             this.mapError = 'Koordinat lokasi tidak valid.';
                             return;
                         }

                         try {
                             const map = window.L.map(element, {
                                 scrollWheelZoom: false,
                                 attributionControl: false,
                             }).setView(point, 16);
                             window.L.control.attribution({ prefix: false }).addTo(map);
                             window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                 maxZoom: 19,
                                 attribution: '&copy; <a href=&quot;https://www.openstreetmap.org/copyright&quot;>OpenStreetMap contributors</a>',
                             }).addTo(map);
                             window.L.marker(point).addTo(map);
                             this.evidenceMaps.push(map);
                             window.setTimeout(() => map.invalidateSize({ pan: false }), 150);
                         } catch (error) {
                             this.mapError = 'Peta OpenStreetMap gagal ditampilkan.';
                         }
                     });
                 },
             }"
             @attendance-evidence-open.window="openEvidence($event.detail)"
             @keydown.escape.window="closeEvidence()"
             class="{{ $summary ? 'mt-4 sm:mt-6' : '' }} min-w-0 rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5" aria-labelledby="approval-heading">
        <div class="flex items-center justify-between gap-3">
            <h2 id="approval-heading" class="font-display text-base font-semibold text-[#1A1B23]">{{ $isManager ? 'Persetujuan Absensi' : 'Riwayat Absensi' }}</h2>
            <div class="flex items-center gap-2">
                @if ($canManageAttendanceSettings)
                    <div x-data="{ settingsOpen: @js($errors->has('work_start') || $errors->has('late_tolerance_minutes') || $errors->has('auto_approve_on_time')) }">
                        <button type="button" @click="settingsOpen = true" aria-haspopup="dialog" :aria-expanded="settingsOpen.toString()"
                                class="inline-flex h-9 items-center gap-1.5 rounded border border-[#CBD5E1] bg-white px-3 text-xs font-medium text-[#1A1B23] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                            <x-icon name="settings" size="size-4" /> Atur Jam Kerja
                        </button>

                        <div x-cloak x-show="settingsOpen" x-transition.opacity
                             class="fixed inset-0 z-[70] flex items-end justify-center bg-gray-900/50 p-0 sm:items-center sm:p-5"
                             role="dialog" aria-modal="true" aria-labelledby="attendance-settings-title"
                             @click.self="settingsOpen = false" @keydown.escape.window="settingsOpen = false">
                            <div x-show="settingsOpen" x-transition
                                 class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-2xl bg-white shadow-xl sm:rounded-2xl">
                                <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-[#E2E8F0] bg-white px-5 py-4 sm:px-6">
                                    <div>
                                        <h3 id="attendance-settings-title" class="font-display text-base font-semibold text-[#1A1B23]">Pengaturan Absensi</h3>
                                        <p class="mt-1 text-xs text-[#64748B]">Atur batas waktu check-in dan persetujuan otomatis.</p>
                                    </div>
                                    <button type="button" @click="settingsOpen = false" aria-label="Tutup pengaturan absensi"
                                            class="inline-flex size-9 shrink-0 items-center justify-center rounded text-[#64748B] hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                                        <x-icon name="x" size="size-4" />
                                    </button>
                                </header>

                                <form method="POST" action="{{ route('settings.attendance.update') }}"
                                      x-data="{
                                          workStart: @js(old('work_start', $attendanceSettings['work_start'])),
                                          applyWorkStart: @js((bool) old('apply_work_start', false)),
                                          tolerance: @js((int) old('late_tolerance_minutes', $attendanceSettings['late_tolerance_minutes'])),
                                          lateTime() {
                                              const [hour, minute] = this.workStart.split(':').map(Number);
                                              const total = (hour * 60 + minute + Number(this.tolerance)) % 1440;
                                              return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
                                          },
                                      }"
                                      class="space-y-5 px-5 py-5 sm:px-6">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="auto_approve_on_time" value="0">

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-2 flex items-center gap-2 text-sm font-medium text-[#1A1B23]">
                                                <input type="checkbox" name="apply_work_start" value="1" x-model="applyWorkStart" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                                Samakan jam masuk semua hari kerja
                                            </label>
                                            <input id="attendance-work-start" type="time" name="work_start" x-model="workStart" x-bind:disabled="!applyWorkStart" x-bind:required="applyWorkStart"
                                                   class="h-11 w-full rounded border border-[#CBD5E1] bg-white px-3 text-sm text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                                            @error('work_start') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            <a href="{{ route('settings.work') }}" class="mt-1 inline-block text-xs text-blue-700 hover:underline">Atur jadwal berbeda untuk tiap hari</a>
                                        </div>
                                        <div>
                                            <label for="attendance-late-tolerance" class="mb-1.5 block text-sm font-medium text-[#1A1B23]">Toleransi terlambat</label>
                                            <div class="relative">
                                                <input id="attendance-late-tolerance" type="number" name="late_tolerance_minutes" min="0" max="180" x-model.number="tolerance" required
                                                       class="h-11 w-full rounded border border-[#CBD5E1] bg-white px-3 pr-14 text-sm text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                                                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-[#64748B]">menit</span>
                                            </div>
                                            @error('late_tolerance_minutes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-[#E2E8F0] p-4 text-sm font-medium text-[#1A1B23]">
                                        <input type="checkbox" name="auto_approve_on_time" value="1"
                                               @checked((bool) old('auto_approve_on_time', $attendanceSettings['auto_approve_on_time']))
                                               class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span>
                                            <span class="block">Setujui otomatis absensi tepat waktu</span>
                                            <span class="mt-1 block text-xs font-normal text-[#64748B]">Absensi tepat waktu langsung disetujui; absensi terlambat tetap menunggu persetujuan.</span>
                                        </span>
                                    </label>
                                    @error('auto_approve_on_time') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                                    <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                                        <p>Batas check-in tepat waktu mengikuti jam masuk pada jadwal hari tersebut ditambah toleransi <strong x-text="tolerance"></strong> menit.</p>
                                        <p x-show="applyWorkStart" class="mt-1">Jika jam masuk disamakan, batasnya menjadi pukul <strong x-text="lateTime()"></strong>.</p>
                                        <p class="mt-1 text-xs text-blue-800">Setelah batas tersebut, absensi berstatus terlambat dan menunggu persetujuan atasan atau kepala divisi.</p>
                                    </div>

                                    <p class="text-xs leading-relaxed text-[#64748B]">Pengaturan berlaku untuk check-in berikutnya. Kepala divisi diatur melalui Manajemen Divisi.</p>

                                    <footer class="flex flex-col-reverse gap-2 border-t border-[#E2E8F0] pt-4 sm:flex-row sm:justify-end">
                                        <button type="button" @click="settingsOpen = false"
                                                class="inline-flex min-h-11 items-center justify-center rounded border border-[#CBD5E1] px-4 text-sm font-medium text-[#1A1B23] hover:bg-slate-50">
                                            Batal
                                        </button>
                                        <button type="submit"
                                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded bg-[#1D4ED8] px-4 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                                            <x-icon name="check" size="size-4" /> Simpan Pengaturan
                                        </button>
                                    </footer>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                <span class="inline-flex items-center gap-1 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1 text-xs font-medium tabular-nums text-[#64748B] lg:hidden" title="Jumlah filter aktif">
                    <x-icon name="filter" size="size-3.5" /> {{ $activeFilters }}/{{ $isManager ? 3 : 2 }}
                </span>
            </div>
        </div>

        <form data-live-page-search data-live-results="#attendance-search-results" data-live-pagination="#attendance-search-pagination"
              data-live-count="#attendance-search-count" data-count-label="absensi"
              method="GET" action="{{ route('attendance.index') }}" role="search" class="mt-4 flex flex-col gap-2.5 lg:flex-row lg:flex-wrap lg:items-center lg:gap-3">
            <span class="hidden h-10 items-center gap-2 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-3 text-xs font-medium tabular-nums text-[#64748B] lg:flex" title="Jumlah filter aktif (tanggal, divisi, status)">
                <x-icon name="filter" size="size-4" /> {{ $activeFilters }}/{{ $isManager ? 3 : 2 }}
            </span>

            <div class="relative min-w-0 flex-1">
                <label for="att-search" class="sr-only">Cari nama atau NIK</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]"><x-icon name="search" size="size-4" /></span>
                <input id="att-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search"
                       class="h-10 w-full rounded border border-[#E2E8F0] bg-white pl-9 pr-3 text-sm text-[#1A1B23] placeholder-[#64748B] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:text-xs">
            </div>

            <div class="grid grid-cols-2 gap-2.5 lg:contents">
                <div class="relative min-w-0">
                    <label for="att-date" class="sr-only">Tanggal</label>
                    <input id="att-date" type="date" name="date" value="{{ $dateValue }}" @change="$el.form.requestSubmit()"
                           class="h-10 w-full rounded border border-[#E2E8F0] bg-white px-3 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8]">
                </div>

                @if ($isManager)
                    <div class="relative min-w-0">
                        <label for="att-division" class="sr-only">Divisi</label>
                        <select id="att-division" name="division" @change="$el.form.requestSubmit()"
                                class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-36">
                            <option value="">Divisi</option>
                            @foreach ($departments as $d)
                                <option value="{{ $d->id_departemen }}" @selected($filters['division'] === $d->id_departemen)>{{ $d->nama_departemen }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
                    </div>
                @endif
            </div>

            <div class="relative">
                <label for="att-status" class="sr-only">Status</label>
                <select id="att-status" name="status" @change="$el.form.requestSubmit()"
                        class="h-10 w-full appearance-none rounded border border-[#E2E8F0] bg-white pl-3 pr-8 text-xs text-[#1A1B23] focus:border-[#1D4ED8] focus:outline-none focus:ring-1 focus:ring-[#1D4ED8] lg:w-44">
                    <option value="">Status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[#64748B]"><x-icon name="chevron-down" size="size-4" /></span>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-0.5 lg:contents">
                <a data-live-search-export="xlsx" href="{{ route('attendance.export.xlsx', $query) }}"
                   class="inline-flex h-10 items-center justify-center gap-1.5 rounded bg-[#DCFCE7] px-3 text-[13px] font-medium text-[#15803D] hover:bg-emerald-200/70 focus-visible:outline-2 focus-visible:outline-[#15803D]">
                    <x-icon name="excel" size="size-4" /> Export Excel
                </a>
                <a data-live-search-export="print" href="{{ route('attendance.export.print', $query) }}" target="_blank" rel="noopener"
                   class="inline-flex h-10 items-center justify-center gap-1.5 rounded bg-[#FFDAD6] px-3 text-[13px] font-medium text-[#93000A] hover:bg-red-200/70 focus-visible:outline-2 focus-visible:outline-[#93000A]">
                    <x-icon name="pdf" size="size-4" /> Export PDF
                </a>
            </div>
        </form>

        <p id="attendance-search-count" aria-live="polite" class="mt-2 text-xs text-[#64748B]">{{ $rows->total() }} absensi ditemukan</p>

        <div id="attendance-search-results" data-live-page-results data-result-count="{{ $rows->total() }}">
        @if ($isManager && ! in_array($filters['status'], ['approved', 'rejected'], true))
            <section class="mt-3 flex flex-col gap-3 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3 sm:flex-row sm:items-center sm:justify-between" aria-label="Persetujuan massal">
                <p class="text-xs text-[#475569]">
                    {{ $bulkPendingCount }} absensi menunggu pada filter ini. Tindakan berlaku ke semua halaman.
                </p>
                <div class="flex flex-wrap gap-2">
                    @foreach (['approved' => ['Setujui semua', 'bg-green-700 hover:bg-green-800'], 'rejected' => ['Tolak semua', 'bg-red-700 hover:bg-red-800']] as $decision => [$label, $buttonClass])
                        <form method="POST" action="{{ route('attendance.bulk-decision', $query) }}"
                              onsubmit="return confirm('{{ $decision === 'approved' ? 'Setujui' : 'Tolak' }} semua {{ $bulkPendingCount }} absensi menunggu yang cocok dengan filter?')">
                            @csrf
                            <input type="hidden" name="decision" value="{{ $decision }}">
                            <button type="submit" @disabled($bulkPendingCount === 0)
                                    class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded px-3 text-xs font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-50 {{ $buttonClass }}">
                                <x-icon :name="$decision === 'approved' ? 'check' : 'x'" size="size-4" /> {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($rows->isEmpty())
            <div class="mt-4 flex flex-col items-center justify-center gap-2 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] p-6 text-center">
                <x-icon name="calendar" size="size-8" class="text-[#64748B]" />
                @if ($activeFilters > 0 || $filters['q'] !== '')
                    <p class="text-sm text-[#64748B]">Tidak ada data absensi yang cocok dengan filter ini.</p>
                    <a href="{{ route('attendance.index', ['date' => '']) }}" class="text-[13px] font-medium text-[#1D4ED8] hover:underline">Lihat semua tanggal</a>
                @else
                    <p class="text-sm text-[#64748B]">Belum ada data absensi.</p>
                @endif
            </div>
        @else
            <div class="mobile-table-scroll mt-4 overflow-x-auto rounded-lg border border-[#E2E8F0]">
                <table class="mobile-card-table w-full min-w-[860px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-xs font-semibold text-[#434655]">
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Employee Name</th>
                            <th scope="col" class="px-4 py-3 whitespace-nowrap">Divisi</th>
                            <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Check-in</th>
                            <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Check-out</th>
                            <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Evidence</th>
                            <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                            <th scope="col" class="px-4 py-3 text-center whitespace-nowrap">Other</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach ($rows as $a)
                        @php
                            $badge = $statusBadge[$a->status] ?? $statusBadge['hadir'];
                            $nama = $a->employee?->nama_lengkap ?? '-';
                            $checkInMap = $openStreetMapLocation($a->lat_masuk, $a->long_masuk);
                            $checkOutMap = $openStreetMapLocation($a->lat_keluar, $a->long_keluar);
                            $evidence = [
                                'employeeName' => $nama,
                                'date' => \Carbon\CarbonImmutable::parse($a->tanggal)->locale('id')->translatedFormat('j F Y'),
                                'checkIn' => [
                                    'time' => $a->jam_masuk ? $time($a->jam_masuk) : null,
                                    'photo' => $a->foto_masuk ? route('attendance.photo', [$a, 'masuk']) : null,
                                    'latitude' => $checkInMap['latitude'] ?? null,
                                    'longitude' => $checkInMap['longitude'] ?? null,
                                    'mapLink' => $checkInMap['link'] ?? null,
                                    'coordinates' => $checkInMap['coordinates'] ?? null,
                                ],
                                'checkOut' => [
                                    'hasDetails' => (bool) ($a->foto_keluar || $a->jam_keluar || $checkOutMap),
                                    'time' => $a->jam_keluar ? $time($a->jam_keluar) : null,
                                    'photo' => $a->foto_keluar ? route('attendance.photo', [$a, 'keluar']) : null,
                                    'latitude' => $checkOutMap['latitude'] ?? null,
                                    'longitude' => $checkOutMap['longitude'] ?? null,
                                    'mapLink' => $checkOutMap['link'] ?? null,
                                    'coordinates' => $checkOutMap['coordinates'] ?? null,
                                ],
                            ];
                            $hasEvidence = $a->foto_masuk || $checkInMap || $a->foto_keluar || $a->jam_keluar || $checkOutMap;
                        @endphp
                        <tr>
                            <td data-label="Karyawan" class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex"><x-avatar :name="$nama" :photo="$a->employee?->photo_url" size="size-10" /></span>
                                    <span class="whitespace-nowrap">
                                        <span class="block text-gray-900">{{ $nama }}</span>
                                        @if ($showDateColumn)
                                            <span class="block text-[11px] text-gray-500">{{ \Carbon\CarbonImmutable::parse($a->tanggal)->locale('id')->translatedFormat('j M Y') }}</span>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td data-label="Divisi" class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $a->employee?->department?->nama_departemen ?? '-' }}</td>
                            <td data-label="Check-in" class="whitespace-nowrap px-4 py-3 text-center tabular-nums text-gray-900">{{ $time($a->jam_masuk) }}</td>
                            <td data-label="Check-out" class="whitespace-nowrap px-4 py-3 text-center tabular-nums text-gray-900">{{ $time($a->jam_keluar) }}</td>
                            <td data-label="Bukti" class="px-4 py-3 text-center text-xs">
                                @if ($hasEvidence)
                                    <button type="button"
                                            @click="$dispatch('attendance-evidence-open', @js($evidence))"
                                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 font-medium text-blue-700 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                        Lihat detail
                                    </button>
                                @else
                                    <span class="text-gray-400">Tidak tersedia</span>
                                @endif
                            </td>
                            <td data-label="Status" class="px-4 py-3 text-center">
                                <span class="inline-flex whitespace-nowrap rounded-md border px-3 py-1 text-xs font-medium {{ $badge[1] }}">{{ $badge[0] }}</span>
                            </td>
                            <td data-label="Aksi" class="px-4 py-3 text-center">
                                @if ($canApprove[$a->id_absensi] ?? false)
                                    <div x-data="{ open: false, top: 0, left: 0 }" @keydown.escape="open = false" @scroll.window="open = false" @resize.window="open = false" class="inline-block">
                                        <button type="button" aria-haspopup="true" :aria-expanded="open.toString()"
                                                @click="const r = $el.getBoundingClientRect(); top = r.bottom + 4; left = Math.max(8, r.right - 176); open = !open"
                                                class="inline-flex items-center gap-2 rounded-md border border-blue-600 bg-white px-3 py-1.5 text-xs text-gray-800 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-500">
                                            Action <x-icon name="chevron-down" size="size-4" />
                                        </button>
                                        <div x-cloak x-show="open" @click.outside="open = false" x-transition
                                             :style="'top:' + top + 'px; left:' + left + 'px'"
                                             class="fixed z-50 w-44 rounded-xl bg-white p-1 text-left shadow-lg ring-1 ring-gray-100">
                                            <form method="POST" action="{{ route('attendance.approve', $a) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-green-700 hover:bg-green-50">
                                                    <x-icon name="check" size="size-4" /> Setujui
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('attendance.reject', $a) }}" onsubmit="return confirm('Tolak absensi {{ e($nama) }}? Karyawan akan diberi tahu.')">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-red-700 hover:bg-red-50">
                                                    <x-icon name="x" size="size-4" /> Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @else
                                    @php
                                        $state = [
                                            'pending' => ['Menunggu', 'text-amber-600'],
                                            'approved' => ['Disetujui', 'text-green-600'],
                                            'rejected' => ['Ditolak', 'text-red-600'],
                                        ][$a->status_persetujuan];
                                    @endphp
                                    <span class="text-xs font-medium {{ $state[1] }}">{{ $state[0] }}</span>
                                    @if ($a->keterangan)
                                        <span class="mt-1 block max-w-36 text-[10px] leading-snug text-[#64748B]">{{ $a->keterangan }}</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
        </div>

        <div x-cloak x-show="evidenceOpen" x-transition.opacity
             class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900/50 p-3 sm:p-5"
             role="dialog" aria-modal="true" aria-labelledby="attendance-evidence-title"
             @click.self="closeEvidence()">
            <div x-show="evidenceOpen" class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-xl">
                <template x-if="evidence">
                    <div>
                        <header class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-gray-100 bg-white px-4 py-4 sm:px-6">
                            <div>
                                <h2 id="attendance-evidence-title" class="text-base font-semibold text-gray-900">Detail bukti kehadiran</h2>
                                <p class="mt-1 text-xs text-gray-500">
                                    <span x-text="evidence.employeeName"></span>
                                    <span aria-hidden="true">·</span>
                                    <span x-text="evidence.date"></span>
                                </p>
                            </div>
                            <button type="button" @click="closeEvidence()" aria-label="Tutup detail bukti"
                                    class="flex size-10 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus-visible:outline-2 focus-visible:outline-blue-600">
                                <x-icon name="x" size="size-5" />
                            </button>
                        </header>

                        <div class="space-y-5 p-4 sm:p-6">
                            <p x-show="mapError" x-text="mapError" role="status" class="text-xs text-amber-700"></p>

                            <section class="rounded-xl border border-gray-200 p-4" aria-labelledby="attendance-checkin-evidence">
                                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                    <h3 id="attendance-checkin-evidence" class="font-semibold text-gray-900">Check-in</h3>
                                    <p class="text-sm text-gray-600">
                                        Waktu:
                                        <span class="font-medium text-gray-900" x-text="evidence.checkIn.time || 'Tidak tersedia'"></span>
                                    </p>
                                </div>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <h4 class="mb-2 text-sm font-medium text-gray-700">Foto bukti</h4>
                                        <template x-if="evidence.checkIn.photo">
                                            <img :src="evidence.checkIn.photo" alt="Foto bukti check-in"
                                                 class="max-h-72 w-full rounded-lg bg-gray-50 object-contain">
                                        </template>
                                        <template x-if="!evidence.checkIn.photo">
                                            <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">Foto check-in tidak tersedia.</p>
                                        </template>
                                    </div>
                                    <div>
                                        <h4 class="mb-2 text-sm font-medium text-gray-700">Lokasi</h4>
                                        <template x-if="evidence.checkIn.latitude !== null">
                                            <div>
                                                <div x-ref="checkInMap" role="application" aria-label="Peta OpenStreetMap lokasi check-in"
                                                     class="attendance-evidence-map w-full overflow-hidden rounded-lg border border-gray-200"></div>
                                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                                                    <span x-text="evidence.checkIn.coordinates"></span>
                                                    <a :href="evidence.checkIn.mapLink" target="_blank" rel="noopener noreferrer"
                                                       class="font-medium text-blue-700 hover:underline">Buka di OpenStreetMap</a>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="evidence.checkIn.latitude === null">
                                            <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">Lokasi check-in tidak tersedia.</p>
                                        </template>
                                    </div>
                                </div>
                            </section>

                            <section x-show="evidence.checkOut.hasDetails" class="rounded-xl border border-gray-200 p-4"
                                     aria-labelledby="attendance-checkout-evidence">
                                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                    <h3 id="attendance-checkout-evidence" class="font-semibold text-gray-900">Check-out</h3>
                                    <p class="text-sm text-gray-600">
                                        Waktu:
                                        <span class="font-medium text-gray-900" x-text="evidence.checkOut.time || 'Tidak tersedia'"></span>
                                    </p>
                                </div>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <h4 class="mb-2 text-sm font-medium text-gray-700">Foto bukti</h4>
                                        <template x-if="evidence.checkOut.photo">
                                            <img :src="evidence.checkOut.photo" alt="Foto bukti check-out"
                                                 class="max-h-72 w-full rounded-lg bg-gray-50 object-contain">
                                        </template>
                                        <template x-if="!evidence.checkOut.photo">
                                            <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">Foto check-out tidak tersedia.</p>
                                        </template>
                                    </div>
                                    <div>
                                        <h4 class="mb-2 text-sm font-medium text-gray-700">Lokasi</h4>
                                        <template x-if="evidence.checkOut.latitude !== null">
                                            <div>
                                                <div x-ref="checkOutMap" role="application" aria-label="Peta OpenStreetMap lokasi check-out"
                                                     class="attendance-evidence-map w-full overflow-hidden rounded-lg border border-gray-200"></div>
                                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                                                    <span x-text="evidence.checkOut.coordinates"></span>
                                                    <a :href="evidence.checkOut.mapLink" target="_blank" rel="noopener noreferrer"
                                                       class="font-medium text-blue-700 hover:underline">Buka di OpenStreetMap</a>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="evidence.checkOut.latitude === null">
                                            <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">Lokasi check-out tidak tersedia.</p>
                                        </template>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>

    <div id="attendance-search-pagination" data-live-page-pagination class="mt-6">{{ $rows->onEachSide(1)->links('components.pagination') }}</div>
</x-app-layout>
