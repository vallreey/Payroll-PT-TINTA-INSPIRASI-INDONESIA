<x-app-layout title="Backup & Penghapusan Data">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Backup &amp; Penghapusan Data</h1>
            <p class="mt-1 text-sm text-gray-500">Atur backup database dan file aplikasi serta masa simpan riwayat absensi.</p>
        </div>
    </x-slot:heading>

    <div class="mx-auto max-w-3xl space-y-5">
        @if (session('success'))
            <div class="rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-5">
                <h2 class="font-semibold text-gray-900">Jadwal backup</h2>
                <p class="mt-1 text-xs text-gray-500">
                    Backup mencakup data seluruh tabel database, dokumen/foto privat, dan file publik. Arsip disimpan di penyimpanan privat server aplikasi.
                </p>
            </div>

            <form action="{{ route('settings.data-maintenance.update') }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="auto_cleanup_enabled" value="{{ $dataSettings['auto_cleanup_enabled'] ? 1 : 0 }}">
                <input type="hidden" name="attendance_retention_months" value="{{ $dataSettings['attendance_retention_months'] }}">

                <div class="space-y-5">
                    <div class="rounded-lg border border-gray-200 p-4">
                        <label class="flex cursor-pointer items-start gap-3 text-sm font-medium text-gray-800">
                            <input type="hidden" name="automatic_backup_enabled" value="0">
                            <input type="checkbox" name="automatic_backup_enabled" value="1"
                                   @checked((bool) old('automatic_backup_enabled', $dataSettings['automatic_backup_enabled']))
                                   class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>Aktifkan backup otomatis</span>
                        </label>
                        <p class="mt-2 text-xs text-gray-500">Pemeriksaan backup berjalan harian dan membuat arsip saat interval yang dipilih sudah tercapai.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="backup_interval_months" class="mb-2 block text-sm font-medium">Buat backup setiap (bulan)</label>
                            <input id="backup_interval_months" type="number" name="backup_interval_months" min="1" max="60" required
                                   value="{{ old('backup_interval_months', $dataSettings['backup_interval_months']) }}"
                                   class="w-full rounded-lg border-gray-300 text-sm">
                            <p class="mt-1 text-xs text-gray-500">Nilai 1 berarti backup bulanan.</p>
                            @error('backup_interval_months') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="backup_retention_months" class="mb-2 block text-sm font-medium">Simpan arsip backup (bulan)</label>
                            <input id="backup_retention_months" type="number" name="backup_retention_months" min="1" max="60" required
                                   value="{{ old('backup_retention_months', $dataSettings['backup_retention_months']) }}"
                                   class="w-full rounded-lg border-gray-300 text-sm">
                            <p class="mt-1 text-xs text-gray-500">Backup yang lebih lama dari masa ini akan dibersihkan setelah backup berikutnya berhasil.</p>
                            @error('backup_retention_months') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="rounded-lg bg-slate-50 p-4 text-sm text-gray-700">
                        Backup terakhir:
                        <span class="font-medium">
                            {{ $dataSettings['last_backup_at']
                                ? \Carbon\CarbonImmutable::parse($dataSettings['last_backup_at'])->locale('id')->translatedFormat('j F Y H.i')
                                : 'Belum pernah dibuat' }}
                        </span>
                        <p class="mt-1 text-xs text-gray-500">Arsip tidak dapat diakses melalui URL publik. Simpan salinan di lokasi terpisah jika perlu perlindungan dari kerusakan server.</p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
                    <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan Pengaturan</button>
                </div>
            </form>

            <form action="{{ route('settings.data-maintenance.run') }}" method="POST" class="mt-5 border-t border-gray-100 pt-5">
                @csrf
                <button type="submit" class="rounded-lg bg-slate-800 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-900">
                    Buat Backup Sekarang
                </button>
            </form>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-gray-900">Penghapusan otomatis riwayat absensi</h2>
            <p class="mt-1 text-xs text-gray-500">Riwayat yang masih terhubung dengan payroll belum dibayar tetap dilindungi.</p>

            <form action="{{ route('settings.data-maintenance.update') }}" method="POST" class="mt-5">
                @csrf
                @method('PUT')

                <input type="hidden" name="automatic_backup_enabled" value="{{ $dataSettings['automatic_backup_enabled'] ? 1 : 0 }}">
                <input type="hidden" name="backup_interval_months" value="{{ $dataSettings['backup_interval_months'] }}">
                <input type="hidden" name="backup_retention_months" value="{{ $dataSettings['backup_retention_months'] }}">

                <div class="space-y-4">
                    <div class="rounded-lg border border-gray-200 p-4">
                        <label class="flex cursor-pointer items-start gap-3 text-sm font-medium text-gray-800">
                            <input type="hidden" name="auto_cleanup_enabled" value="0">
                            <input type="checkbox" name="auto_cleanup_enabled" value="1"
                                   @checked((bool) old('auto_cleanup_enabled', $dataSettings['auto_cleanup_enabled']))
                                   class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>Aktifkan penghapusan otomatis</span>
                        </label>
                        <p class="mt-2 text-xs text-gray-500">Matikan pilihan ini untuk menghentikan penghapusan otomatis data absensi lama.</p>
                    </div>

                    <div>
                        <label for="attendance_retention_months" class="mb-2 block text-sm font-medium">Masa simpan riwayat absensi (bulan)</label>
                        <input id="attendance_retention_months" type="number" name="attendance_retention_months" min="1" max="60" required
                               value="{{ old('attendance_retention_months', $dataSettings['attendance_retention_months']) }}"
                               class="w-full rounded-lg border-gray-300 text-sm sm:max-w-xs">
                        <p class="mt-1 text-xs text-gray-500">Foto bukti ikut dibersihkan setelah masa ini. Data absensi yang payroll-nya belum dibayar tetap dipertahankan.</p>
                        @error('attendance_retention_months') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan Pengaturan</button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
