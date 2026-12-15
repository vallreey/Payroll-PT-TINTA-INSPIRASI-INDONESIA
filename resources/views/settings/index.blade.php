<x-app-layout title="Settings">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Settings</h1>
            <p class="mt-1 text-sm text-gray-500">Kelola pengaturan aplikasi dan akun Anda.</p>
        </div>
    </x-slot:heading>

    @php
        $userRole = auth()->user()->role;
    @endphp

    @if (session('success'))
        <div class="mb-5 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        @if ($userRole === 'super_admin')
            <a href="{{ route('settings.company') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <x-icon name="building-2" size="size-6" />
                </div>
                <h2 class="font-semibold text-gray-900">Informasi Perusahaan</h2>
                <p class="mt-2 text-sm text-gray-500">Kelola identitas dan informasi perusahaan.</p>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur informasi <x-icon name="arrow-right" size="size-4" /></span>
            </a>

            <a href="{{ route('settings.work') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <x-icon name="clock" size="size-6" />
                </div>
                <h2 class="font-semibold text-gray-900">Pengaturan Jam Kerja</h2>
                <p class="mt-2 text-sm text-gray-500">Atur jam masuk, toleransi keterlambatan, jam pulang, dan hari kerja.</p>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur jam kerja <x-icon name="arrow-right" size="size-4" /></span>
            </a>

            <a href="{{ route('settings.data-maintenance') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <x-icon name="documents" size="size-6" />
                </div>
                <h2 class="font-semibold text-gray-900">Backup &amp; Penghapusan Data</h2>
                <p class="mt-2 text-sm text-gray-500">Atur backup data dan file, masa penyimpanan, serta penghapusan riwayat absensi otomatis.</p>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur backup data <x-icon name="arrow-right" size="size-4" /></span>
            </a>

            <a href="{{ route('settings.payroll') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-green-50 text-green-600">
                    <x-icon name="payroll" size="size-6" />
                </div>
                <h2 class="font-semibold text-gray-900">Aturan Penggajian</h2>
                <p class="mt-2 text-sm text-gray-500">Atur cutoff, uang makan, premi kehadiran, tunjangan, dan potongan gaji.</p>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur penggajian <x-icon name="arrow-right" size="size-4" /></span>
            </a>

            <a href="{{ route('settings.attendance-special') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-cyan-50 text-cyan-600">
                    <x-icon name="map-pin" size="size-6" />
                </div>
                <h2 class="font-semibold text-gray-900">Absensi Khusus</h2>
                <p class="mt-2 text-sm text-gray-500">Pilih role yang dapat absen di beberapa titik lokasi tujuan pada hari yang sama.</p>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur role absensi <x-icon name="arrow-right" size="size-4" /></span>
            </a>

            <a href="{{ route('settings.employee-documents') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <x-icon name="document" size="size-6" />
                </div>
                <h2 class="font-semibold text-gray-900">Dokumen Karyawan</h2>
                <p class="mt-2 text-sm text-gray-500">Tambah jenis dokumen karyawan, atur status aktif, dan batas ukuran unggah.</p>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur dokumen <x-icon name="arrow-right" size="size-4" /></span>
            </a>
            
            <a href="{{ route('settings.holidays') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-red-50 text-red-600">
                    <x-icon name="calendar-days" size="size-6" />
                </div>
                <h2 class="font-semibold text-gray-900">Kalender Hari Libur</h2>
                <p class="mt-2 text-sm text-gray-500">Kelola tanggal libur nasional dan hari libur perusahaan.</p>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur kalender <x-icon name="arrow-right" size="size-4" /></span>
            </a>
        @endif

        <a href="{{ route('settings.notifications') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
            <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <x-icon name="bell" size="size-6" />
            </div>
            <h2 class="font-semibold text-gray-900">Pengaturan Notifikasi</h2>
            <p class="mt-2 text-sm text-gray-500">Atur notifikasi yang ingin Anda terima.</p>
            <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur notifikasi <x-icon name="arrow-right" size="size-4" /></span>
        </a>

        <a href="{{ route('settings.preferences') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
            <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-purple-50 text-purple-600">
                <x-icon name="sliders-horizontal" size="size-6" />
            </div>
            <h2 class="font-semibold text-gray-900">Preferensi Aplikasi</h2>
            <p class="mt-2 text-sm text-gray-500">Sesuaikan bahasa dan tampilan data aplikasi.</p>
            <span class="mt-5 inline-flex items-center gap-2 text-sm font-medium text-blue-600">Atur preferensi <x-icon name="arrow-right" size="size-4" /></span>
        </a>
    </div>
</x-app-layout>