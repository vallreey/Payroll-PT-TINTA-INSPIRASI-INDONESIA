<x-app-layout title="Settings">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Settings</h1>
        <p class="mt-0.5 text-xs text-gray-700">
            Kelola konfigurasi dan preferensi aplikasi Payroll.
        </p>
    </x-slot:heading>

    <div class="mx-auto max-w-6xl space-y-6">

        <section class="rounded-2xl bg-gradient-to-r from-cyan-500 to-indigo-700 p-6 text-white shadow-card sm:p-8">
            <div class="flex items-center gap-4">
                <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white/20">
                    <x-icon name="settings" size="size-7" />
                </div>
                <div>
                    <h2 class="text-lg font-semibold sm:text-xl">Pengaturan Aplikasi</h2>
                    <p class="mt-1 text-sm text-white/80">
                        Atur konfigurasi perusahaan dan preferensi penggunaan aplikasi.
                    </p>
                </div>
            </div>
        </section>

        <section>
            <div class="mb-4">
                <h2 class="font-semibold text-gray-900">Pengaturan Umum</h2>
                <p class="mt-1 text-xs text-gray-500">Pilih kategori pengaturan yang ingin dikelola.</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">

                @if (auth()->user()->isSuperAdmin())
                    <a href="{{ route('settings.company') }}"
                        class="group rounded-2xl bg-white p-5 shadow-card transition hover:-translate-y-1 hover:shadow-lg sm:p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex size-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                <x-icon name="building-2" size="size-6" />
                            </div>
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-[11px] font-medium text-blue-600">Super Admin</span>
                        </div>
                        <h3 class="mt-4 font-semibold text-gray-900">Informasi Perusahaan</h3>
                        <p class="mt-2 text-sm leading-6 text-gray-500">
                            Kelola nama, email, nomor telepon, website, alamat, dan deskripsi perusahaan.
                        </p>
                        <div class="mt-5 flex items-center justify-between text-sm font-medium text-blue-600">
                            Kelola Pengaturan
                            <x-icon name="arrow-right" size="size-4" class="transition group-hover:translate-x-1" />
                        </div>
                    </a>

                    <a href="{{ route('settings.work') }}"
                        class="group rounded-2xl bg-white p-5 shadow-card transition hover:-translate-y-1 hover:shadow-lg sm:p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex size-12 items-center justify-center rounded-xl bg-purple-50 text-purple-600">
                                <x-icon name="calendar-clock" size="size-6" />
                            </div>
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-[11px] font-medium text-blue-600">Super Admin</span>
                        </div>
                        <h3 class="mt-4 font-semibold text-gray-900">Pengaturan Jam Kerja</h3>
                        <p class="mt-2 text-sm leading-6 text-gray-500">
                            Atur jam masuk, jam pulang, batas Early Clock In, dan hari kerja.
                        </p>
                        <div class="mt-5 flex items-center justify-between text-sm font-medium text-blue-600">
                            Kelola Pengaturan
                            <x-icon name="arrow-right" size="size-4" class="transition group-hover:translate-x-1" />
                        </div>
                    </a>
                @endif

                <a href="{{ route('settings.notifications') }}"
                    class="group rounded-2xl bg-white p-5 shadow-card transition hover:-translate-y-1 hover:shadow-lg sm:p-6">
                    <div class="flex size-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <x-icon name="bell" size="size-6" />
                    </div>
                    <h3 class="mt-4 font-semibold text-gray-900">Pengaturan Notifikasi</h3>
                    <p class="mt-2 text-sm leading-6 text-gray-500">
                        Atur pemberitahuan terkait absensi, izin dan cuti, serta penggajian.
                    </p>
                    <div class="mt-5 flex items-center justify-between text-sm font-medium text-blue-600">
                        Kelola Pengaturan
                        <x-icon name="arrow-right" size="size-4" class="transition group-hover:translate-x-1" />
                    </div>
                </a>

                <a href="{{ route('settings.preferences') }}"
                    class="group rounded-2xl bg-white p-5 shadow-card transition hover:-translate-y-1 hover:shadow-lg sm:p-6">
                    <div class="flex size-12 items-center justify-center rounded-xl bg-green-50 text-green-600">
                        <x-icon name="sliders-horizontal" size="size-6" />
                    </div>
                    <h3 class="mt-4 font-semibold text-gray-900">Preferensi Aplikasi</h3>
                    <p class="mt-2 text-sm leading-6 text-gray-500">
                        Sesuaikan kerapatan tampilan dan konfirmasi sebelum keluar dari akun.
                    </p>
                    <div class="mt-5 flex items-center justify-between text-sm font-medium text-blue-600">
                        Kelola Pengaturan
                        <x-icon name="arrow-right" size="size-4" class="transition group-hover:translate-x-1" />
                    </div>
                </a>

            </div>
        </section>

        <section class="rounded-xl border border-blue-100 bg-blue-50 p-4">
            <div class="flex items-start gap-3">
                <x-icon name="info" size="size-5" class="mt-0.5 text-blue-600" />
                <div>
                    <h3 class="text-sm font-medium text-gray-800">Informasi Pengaturan</h3>
                    <p class="mt-1 text-xs leading-5 text-gray-600">
                        Informasi perusahaan dan jam kerja hanya dapat dikelola oleh Super Admin.
                        Preferensi notifikasi dan tampilan dapat diatur oleh masing-masing pengguna.
                    </p>
                </div>
            </div>
        </section>

    </div>

</x-app-layout>
