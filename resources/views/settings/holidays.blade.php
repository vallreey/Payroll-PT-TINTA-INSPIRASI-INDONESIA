<x-app-layout title="Kalender Hari Libur">
    <x-slot:heading>
        Kalender Hari Libur
    </x-slot:heading>

    <div class="max-w-3xl space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800">
                Pengaturan Hari Libur
            </h2>

            <p class="mt-2 text-sm text-gray-500">
                Masukkan tanggal hari libur nasional atau cuti bersama.
                Satu tanggal untuk setiap baris dengan format YYYY-MM-DD.
            </p>

            @if (session('success'))
                <div class="mt-4 rounded-lg bg-green-50 p-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->has('dates'))
                <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    {{ $errors->first('dates') }}
                </div>
            @endif

            <form action="{{ route('settings.holidays.update') }}" method="POST" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="dates" class="mb-2 block text-sm font-medium text-gray-700">
                        Daftar Tanggal Libur
                    </label>

                    <textarea
                        id="dates"
                        name="dates"
                        rows="10"
                        placeholder="2026-01-01&#10;2026-03-20&#10;2026-12-25"
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >{{ old('dates', implode("\n", $holidays)) }}</textarea>
                </div>

                <p class="text-xs text-gray-500">
                    Contoh: 2026-12-25 untuk tanggal 25 Desember 2026.
                    Kosongkan daftar jika tidak ada tanggal libur tambahan.
                </p>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700"
                    >
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="font-semibold text-gray-800">Tanggal Libur Tersimpan</h3>

            @if (count($holidays))
                <div class="mt-4 space-y-2">
                    @foreach ($holidays as $holiday)
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-4 py-3">
                            <span class="text-sm text-gray-700">{{ $holiday }}</span>
                            <span class="text-xs text-gray-500">Hari libur</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-3 text-sm text-gray-500">
                    Belum ada tanggal libur yang disimpan.
                </p>
            @endif
        </div>
    </div>
</x-app-layout>
