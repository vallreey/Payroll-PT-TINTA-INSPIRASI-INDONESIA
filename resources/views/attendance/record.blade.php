@php
    $time = fn (?string $t) => $t ? substr(str_replace(':', '.', $t), 0, 5) : '-';
    $isOut = $mode === 'keluar';
    $isSpecial = $mode === 'khusus';
    $stateLabels = ['pending' => ['Menunggu persetujuan', 'text-amber-600'], 'approved' => ['Disetujui', 'text-green-600'], 'rejected' => ['Ditolak', 'text-red-600']];
@endphp

<x-app-layout title="Catat Absensi">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Catat Absensi</h1>
        <p class="mt-0.5 text-xs text-gray-700">{{ $now->locale('id')->translatedFormat('l, j F Y') }}, jam masuk {{ $workStart }}</p>
    </x-slot:heading>

    <div class="mx-auto max-w-md space-y-4">

        @if (session('status'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif

        @if (! $employee)
            <section class="rounded-2xl bg-white p-6 text-center shadow-card">
                <p class="text-sm text-gray-700">Akun Anda belum terhubung dengan data karyawan, sehingga absensi tidak dapat dicatat.</p>
                <p class="mt-1 text-xs text-gray-500">Hubungi HRD untuk melengkapi data karyawan Anda.</p>
            </section>
        @else
            @if ($mode !== 'selesai')
                @push('styles')
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
                          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
                    <style>
                        #attendance-location-map { min-height: 220px; height: clamp(220px, 32vh, 320px); }
                    </style>
                @endpush
                @push('scripts')
                    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
                @endpush
            @endif

            {{-- Status hari ini --}}
            <section class="rounded-2xl bg-white p-5 shadow-card" aria-labelledby="today-heading">
                <h2 id="today-heading" class="text-sm font-semibold text-gray-900">Absensi hari ini</h2>
                @if ($isSpecial)
                    @if ($todayRecords->isEmpty())
                        <p class="mt-3 text-xs text-gray-500">Belum ada absensi lokasi tujuan hari ini.</p>
                    @else
                        <div class="mt-3 space-y-2">
                            @foreach ($todayRecords as $record)
                                <div class="flex items-center justify-between rounded-lg border border-gray-100 px-3 py-2">
                                    <div>
                                        <p class="text-sm font-medium text-gray-800">{{ $record->nama_lokasi ?: 'Lokasi tujuan' }}</p>
                                        <p class="text-xs text-gray-500">{{ $time($record->jam_masuk) }}</p>
                                    </div>
                                    <span class="text-xs {{ $record->status_persetujuan === 'approved' ? 'text-green-600' : 'text-amber-600' }}">
                                        {{ $record->status_persetujuan === 'approved' ? 'Disetujui' : 'Menunggu' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @else
                <dl class="mt-4 grid grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs text-gray-500">Check-in</dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ $time($today?->jam_masuk) }}</dd>
                        @if ($today)
                            <dd class="mt-1 text-xs {{ $today->status === 'terlambat' ? 'text-red-600' : 'text-green-600' }}">{{ $today->status === 'terlambat' ? 'Terlambat' : 'Tepat waktu' }}</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Check-out</dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ $time($today?->jam_keluar) }}</dd>
                    </div>
                </dl>
                @if ($today)
                    <p class="mt-4 border-t border-gray-100 pt-3 text-xs text-gray-500">
                        Persetujuan atasan:
                        <span class="font-medium {{ $stateLabels[$today->status_persetujuan][1] }}">{{ $stateLabels[$today->status_persetujuan][0] }}</span>
                    </p>
                @endif
                @unless ($isWorkingDay)
                    <p class="mt-4 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-600">Hari ini bukan hari kerja.</p>
                @endunless
                @endif
            </section>

            @if ($mode === 'selesai')
                <section class="rounded-2xl bg-white p-6 text-center shadow-card">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-green-100 text-green-600"><x-icon name="check" size="size-6" /></span>
                    <p class="mt-3 text-sm font-medium text-gray-900">
                        {{ $today?->status_persetujuan === 'rejected' ? 'Absensi hari ini ditolak atasan.' : 'Absensi hari ini sudah lengkap.' }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $today?->status_persetujuan === 'rejected' ? 'Hubungi HRD untuk koreksi.' : 'Terima kasih. Sampai jumpa besok.' }}
                    </p>
                    <a href="{{ route('attendance.index') }}" class="mt-4 inline-block text-xs font-medium text-blue-600 hover:underline">Lihat riwayat absensi</a>
                </section>
            @else
                {{-- Form check-in / check-out --}}
                <form method="POST" enctype="multipart/form-data" novalidate
                      action="{{ route($isOut ? 'attendance.check-out' : 'attendance.check-in') }}"
                      x-data="attendanceCapture()" @submit="onSubmit($event)"
                      class="space-y-4">
                    @csrf
                    <input type="hidden" name="latitude" :value="lat">
                    <input type="hidden" name="longitude" :value="lng">

                    @if ($isSpecial)
                        <section class="rounded-2xl bg-white p-5 shadow-card">
                            <label for="assignment_id" class="block text-sm font-semibold text-gray-900">Lokasi tujuan</label>
                            @if ($assignments->isEmpty())
                                <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">Belum ada lokasi tujuan yang ditugaskan untuk Anda.</p>
                            @else
                                <select id="assignment_id" name="assignment_id" required class="mt-3 h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800">
                                    <option value="">Pilih lokasi tujuan</option>
                                    @foreach ($assignments as $assignment)
                                        <option value="{{ $assignment->id_tujuan }}">{{ $assignment->nama_lokasi }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </section>
                    @endif

                    {{-- Langkah 1: lokasi --}}
                    <section class="rounded-2xl bg-white p-5 shadow-card" aria-labelledby="loc-heading">
                        <div class="flex items-center justify-between gap-3">
                            <h2 id="loc-heading" class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                                <span class="flex size-6 items-center justify-center rounded-full bg-blue-600 text-xs text-white">1</span> Lokasi
                            </h2>
                            <button type="button" @click="getLocation()" :disabled="loc === 'loading'"
                                    class="flex items-center gap-1 rounded-md border border-gray-200 px-2.5 py-1 text-xs text-gray-700 hover:bg-gray-50 disabled:opacity-50">
                                <x-icon name="refresh" size="size-3.5" /> Ulangi
                            </button>
                        </div>
                        <p class="mt-3 text-sm" role="status" aria-live="polite"
                           :class="{ 'text-gray-500': loc === 'idle' || loc === 'loading', 'text-green-700': loc === 'ok', 'text-red-700': loc === 'error' }"
                           x-text="locMessage">Mengambil lokasi...</p>

                        <div x-show="loc === 'ok'" x-cloak class="mt-4">
                            <div id="attendance-location-map" role="application" aria-label="Peta lokasi absensi OpenStreetMap"
                                 class="relative z-0 isolate overflow-hidden rounded-xl border border-gray-100"></div>
                            <p x-show="mapError" x-text="mapError" role="status" class="mt-2 text-xs text-amber-700"></p>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500">
                                <span class="break-all">Koordinat: <span x-text="lat"></span>, <span x-text="lng"></span></span>
                                <a :href="'https://www.openstreetmap.org/?mlat=' + lat + '&mlon=' + lng + '#map=17/' + lat + '/' + lng"
                                   target="_blank" rel="noopener noreferrer" class="font-medium text-blue-600 hover:underline">
                                    Buka di OpenStreetMap
                                </a>
                            </div>
                        </div>
                    </section>

                    {{-- Langkah 2: foto --}}
                    <section class="rounded-2xl bg-white p-5 shadow-card" aria-labelledby="photo-heading">
                        <h2 id="photo-heading" class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                            <span class="flex size-6 items-center justify-center rounded-full bg-blue-600 text-xs text-white">2</span> Foto bukti kehadiran
                        </h2>

                        <video x-ref="camera" x-show="cameraActive" x-cloak autoplay playsinline muted
                               aria-label="Pratinjau kamera" class="mt-3 aspect-[4/3] w-full rounded-xl bg-gray-950 object-cover"></video>
                        <template x-if="preview && !cameraActive">
                            <img :src="preview" alt="Foto bukti kehadiran yang akan dikirim" class="mt-3 aspect-[4/3] w-full rounded-xl object-cover">
                        </template>

                        <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                            <button type="button" @click="cameraActive ? capturePhoto() : startCamera()"
                                    :disabled="cameraLoading || busy"
                                    class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-blue-400 bg-blue-50 px-4 text-sm font-medium text-blue-700 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-blue-500 disabled:cursor-wait disabled:opacity-60">
                                <x-icon name="camera" />
                                <span x-text="cameraLoading ? 'Membuka kamera...' : cameraActive ? 'Ambil foto' : preview ? 'Ambil ulang foto' : 'Buka kamera'">Buka kamera</span>
                            </button>
                            <button type="button" x-show="cameraActive" @click="stopCamera()"
                                    class="min-h-11 w-full rounded-xl border border-gray-200 px-4 text-sm text-gray-700 hover:bg-gray-50 sm:w-auto">
                                Tutup kamera
                            </button>
                        </div>
                        <input id="foto" name="foto" type="file" accept="image/jpeg" class="sr-only" tabindex="-1" aria-hidden="true" x-ref="foto">
                        <p x-show="cameraError" x-text="cameraError" role="alert" class="mt-2 text-xs text-red-700"></p>
                        <p class="mt-2 text-xs text-red-700" x-show="photoError" x-text="photoError" x-cloak></p>
                    </section>

                    {{-- Langkah 3: kirim --}}
                    <button type="submit" :disabled="!ready"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-700 px-4 py-4 text-base font-medium text-white shadow-card focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500 disabled:cursor-not-allowed disabled:opacity-40">
                        <span x-text="busy ? 'Mengirim...' : '{{ $isOut ? 'Check-out sekarang' : 'Check-in sekarang' }}'">{{ $isOut ? 'Check-out sekarang' : 'Check-in sekarang' }}</span>
                    </button>
                    <p class="text-center text-xs text-gray-500">Waktu dicatat oleh server saat Anda menekan tombol kirim.</p>
                </form>

                <script>
                    document.addEventListener('alpine:init', () => {
                        Alpine.data('attendanceCapture', () => ({
                            lat: null, lng: null, loc: 'idle', locMessage: 'Mengambil lokasi...',
                            preview: null, photoError: '', cameraError: '', cameraLoading: false,
                            cameraActive: false, cameraStream: null, locationMap: null, locationMarker: null,
                            mapError: '', busy: false,

                            init() { this.getLocation(); },

                            destroy() {
                                this.stopCamera();
                                if (this.preview) { URL.revokeObjectURL(this.preview); }
                                this.locationMap?.remove();
                            },

                            get ready() {
                                return this.loc === 'ok' && !!this.preview && !this.busy && !this.cameraActive && !this.cameraLoading;
                            },

                            async startCamera() {
                                this.cameraError = '';
                                this.photoError = '';
                                if (!window.isSecureContext) {
                                    this.cameraError = 'Kamera hanya bisa digunakan lewat HTTPS atau localhost.';
                                    return;
                                }
                                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                                    this.cameraError = 'Browser ini tidak mendukung akses kamera. Gunakan browser terbaru.';
                                    return;
                                }

                                this.cameraLoading = true;
                                try {
                                    this.cameraStream = await navigator.mediaDevices.getUserMedia({
                                        video: {
                                            facingMode: { ideal: 'user' },
                                            width: { ideal: 1280 },
                                            height: { ideal: 720 },
                                        },
                                        audio: false,
                                    });
                                    this.cameraActive = true;
                                    this.$refs.camera.srcObject = this.cameraStream;
                                    await this.$refs.camera.play();
                                } catch (error) {
                                    const cameraErrors = {
                                        NotAllowedError: 'Izin kamera ditolak. Aktifkan izin kamera untuk situs ini lalu coba lagi.',
                                        NotFoundError: 'Kamera tidak ditemukan pada perangkat ini.',
                                        NotReadableError: 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.',
                                        OverconstrainedError: 'Kamera tidak mendukung pengaturan yang diminta.',
                                        SecurityError: 'Kamera hanya bisa digunakan lewat HTTPS atau localhost.',
                                    };
                                    this.cameraError = cameraErrors[error.name] ?? `Kamera gagal dibuka (${error.name || 'kesalahan tidak diketahui'}).`;
                                    this.stopCamera();
                                } finally {
                                    this.cameraLoading = false;
                                }
                            },

                            stopCamera() {
                                if (this.cameraStream) {
                                    this.cameraStream.getTracks().forEach((track) => track.stop());
                                    this.cameraStream = null;
                                }
                                if (this.$refs.camera) {
                                    this.$refs.camera.srcObject = null;
                                }
                                this.cameraActive = false;
                            },

                            async capturePhoto() {
                                const video = this.$refs.camera;
                                if (!this.cameraActive || !video.videoWidth || !video.videoHeight) {
                                    this.photoError = 'Kamera belum siap. Tunggu pratinjau tampil lalu coba lagi.';
                                    return;
                                }
                                if (typeof DataTransfer === 'undefined') {
                                    this.photoError = 'Browser ini tidak mendukung pengiriman foto kamera. Gunakan browser terbaru.';
                                    return;
                                }

                                const scale = Math.min(1, 1280 / Math.max(video.videoWidth, video.videoHeight));
                                const canvas = document.createElement('canvas');
                                canvas.width = Math.round(video.videoWidth * scale);
                                canvas.height = Math.round(video.videoHeight * scale);
                                const context = canvas.getContext('2d');
                                if (!context) {
                                    this.photoError = 'Foto tidak dapat diproses. Silakan ambil ulang.';
                                    return;
                                }
                                context.drawImage(video, 0, 0, canvas.width, canvas.height);

                                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
                                if (!blob) {
                                    this.photoError = 'Foto tidak dapat diproses. Silakan ambil ulang.';
                                    return;
                                }

                                const file = new File([blob], 'absensi.jpg', { type: 'image/jpeg' });
                                const transfer = new DataTransfer();
                                transfer.items.add(file);
                                this.$refs.foto.files = transfer.files;
                                if (this.preview) { URL.revokeObjectURL(this.preview); }
                                this.preview = URL.createObjectURL(file);
                                this.photoError = '';
                                this.stopCamera();
                            },

                            updateLocationMap() {
                                if (!window.L) {
                                    this.mapError = 'Peta OpenStreetMap tidak dapat dimuat. Koordinat GPS tetap tersimpan.';
                                    return;
                                }

                                const point = [Number(this.lat), Number(this.lng)];
                                try {
                                    if (!this.locationMap) {
                                        this.locationMap = L.map('attendance-location-map', {
                                            scrollWheelZoom: false,
                                        }).setView(point, 16);
                                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                            maxZoom: 19,
                                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                                        }).addTo(this.locationMap);
                                        this.locationMarker = L.marker(point).addTo(this.locationMap);
                                    } else {
                                        this.locationMap.setView(point, 16);
                                        this.locationMarker.setLatLng(point);
                                        this.locationMap.invalidateSize({ pan: false });
                                    }
                                    this.mapError = '';
                                } catch (error) {
                                    this.mapError = `Peta OpenStreetMap gagal ditampilkan (${error.message}). Koordinat GPS tetap tersimpan.`;
                                }
                            },

                            getLocation() {
                                if (!window.isSecureContext) {
                                    this.loc = 'error';
                                    this.locMessage = 'Lokasi hanya bisa diambil lewat HTTPS atau localhost. Buka aplikasi dari alamat https://.';
                                    return;
                                }
                                if (!navigator.geolocation) {
                                    this.loc = 'error';
                                    this.locMessage = 'Perangkat ini tidak mendukung GPS.';
                                    return;
                                }
                                this.loc = 'loading';
                                this.locMessage = 'Mengambil lokasi...';
                                navigator.geolocation.getCurrentPosition(
                                    (pos) => {
                                        this.lat = pos.coords.latitude.toFixed(7);
                                        this.lng = pos.coords.longitude.toFixed(7);
                                        this.loc = 'ok';
                                        this.locMessage = 'Lokasi ditemukan (akurasi ±' + Math.round(pos.coords.accuracy) + ' m).';
                                        this.$nextTick(() => this.updateLocationMap());
                                    },
                                    (err) => {
                                        this.loc = 'error';
                                        this.lat = this.lng = null;
                                        this.locMessage = err.code === 1
                                            ? 'Izin lokasi ditolak. Aktifkan GPS dan izinkan lokasi untuk situs ini, lalu tekan Ulangi.'
                                            : 'Lokasi tidak ditemukan. Aktifkan GPS lalu tekan Ulangi.';
                                    },
                                    { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
                                );
                            },

                            onSubmit(event) {
                                if (!this.ready) { event.preventDefault(); return; }
                                this.busy = true;
                                this.stopCamera();
                            },
                        }));
                    });
                </script>
            @endif
        @endif
    </div>
</x-app-layout>
