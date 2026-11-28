<x-app-layout title="Pengaturan Jam Kerja">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Pengaturan Jam Kerja</h1>
        <p class="mt-0.5 text-xs text-gray-700">Atur jadwal dan ketentuan waktu kerja karyawan.</p>
    </x-slot:heading>

    <div class="mx-auto max-w-4xl space-y-5">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800">
            <x-icon name="arrow-left" size="size-4" /> Kembali ke Settings
        </a>

        @if (session('status'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('status') }}
            </div>
        @endif

        <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6">
            <div class="mb-6">
                <h2 class="font-semibold text-gray-900">Jadwal Operasional</h2>
                <p class="mt-1 text-xs text-gray-500">Aturan ini digunakan dalam perhitungan status absensi.</p>
            </div>

            <form method="POST" action="{{ route('settings.work.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="jam_masuk" class="mb-2 block text-sm font-medium text-gray-700">Jam Masuk</label>
                        <input id="jam_masuk" name="jam_masuk" type="time" required
                            value="{{ old('jam_masuk', $work['jam_masuk']) }}"
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        @error('jam_masuk') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="jam_pulang" class="mb-2 block text-sm font-medium text-gray-700">Jam Pulang</label>
                        <input id="jam_pulang" name="jam_pulang" type="time" required
                            value="{{ old('jam_pulang', $work['jam_pulang']) }}"
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        @error('jam_pulang') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="toleransi_awal" class="mb-2 block text-sm font-medium text-gray-700">
                        Batas Early Clock In (menit)
                    </label>
                    <input id="toleransi_awal" name="toleransi_awal" type="number" min="0" max="180" required
                        value="{{ old('toleransi_awal', $work['toleransi_awal']) }}"
                        class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-gray-400">Contoh: 30 menit berarti check-in pada atau sebelum 08.30 dikategorikan Early Clock In jika jam masuk 09.00.</p>
                    @error('toleransi_awal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <p class="mb-3 text-sm font-medium text-gray-700">Hari Kerja</p>
                    @php
                        $days = [
                            1 => 'Senin',
                            2 => 'Selasa',
                            3 => 'Rabu',
                            4 => 'Kamis',
                            5 => 'Jumat',
                            6 => 'Sabtu',
                            7 => 'Minggu',
                        ];
                        $selectedDays = old('hari_kerja', $work['hari_kerja']);
                    @endphp

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($days as $number => $day)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 p-3 text-sm text-gray-700 hover:bg-gray-50">
                                <input type="checkbox" name="hari_kerja[]" value="{{ $number }}"
                                    @checked(in_array($number, $selectedDays))
                                    class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                {{ $day }}
                            </label>
                        @endforeach
                    </div>
                    @error('hari_kerja') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('hari_kerja.*') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end border-t border-gray-100 pt-5">
                    <button type="submit" class="rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-700 px-6 py-3 text-sm font-medium text-white hover:opacity-90">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </section>
    </div>

</x-app-layout>
