<x-app-layout title="Pengaturan Jam Kerja">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Pengaturan Jam Kerja</h1>
            <p class="mt-1 text-sm text-gray-500">Atur jadwal operasional dan ketentuan jam kerja.</p>
        </div>
    </x-slot:heading>

    <div class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @if (session('success'))
            <div class="mb-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        <form action="{{ route('settings.work.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium">Jam Masuk</label>
                    <input type="time" name="work_start" value="{{ old('work_start', $work['work_start'] ?? '09:00') }}" class="w-full rounded-lg border-gray-300 text-sm">
                    @error('work_start') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Jam Pulang</label>
                    <input type="time" name="work_end" value="{{ old('work_end', $work['work_end'] ?? '16:00') }}" class="w-full rounded-lg border-gray-300 text-sm">
                    @error('work_end') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Toleransi Keterlambatan</label>
                    <input type="number" name="late_tolerance_minutes" min="0" max="180" value="{{ old('late_tolerance_minutes', $work['late_tolerance_minutes'] ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Menit setelah jam masuk yang masih dihitung tepat waktu dan otomatis disetujui.</p>
                    @error('late_tolerance_minutes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6">
                <label class="mb-3 block text-sm font-medium">Hari Kerja</label>
                @php
                    $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
                    $selectedDays = old('work_days', $work['work_days'] ?? [1, 2, 3, 4, 5]);
                @endphp

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($days as $number => $day)
                        <label class="flex items-center gap-2 rounded-lg border border-gray-200 p-3 text-sm">
                            <input type="checkbox" name="work_days[]" value="{{ $number }}" @checked(in_array($number, $selectedDays)) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            {{ $day }}
                        </label>
                    @endforeach
                </div>
                @error('work_days') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="mt-6">
                <label class="mb-2 block text-sm font-medium">Batas Menit Absen Lebih Awal</label>
                <input type="number" name="early_minutes" min="0" max="180" value="{{ old('early_minutes', $work['early_minutes'] ?? 30) }}" class="w-full rounded-lg border-gray-300 text-sm sm:max-w-xs">
                <p class="mt-1 text-xs text-gray-500">Contoh: 30 menit sebelum jam masuk.</p>
                @error('early_minutes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="mt-6 grid gap-5 border-t border-gray-100 pt-6 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium">Tanggal Cutoff Penggajian</label>
                    <input type="number" name="cutoff_day" min="1" max="28" value="{{ old('cutoff_day', $payroll['cutoff_day'] ?? 25) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Hari akhir perhitungan gaji dalam periode bulan berjalan.</p>
                    @error('cutoff_day') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium">Pembagi Hari Kerja Cuti</label>
                    <input type="number" name="leave_workdays" min="1" max="31" value="{{ old('leave_workdays', $payroll['leave_workdays'] ?? 23) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Potongan cuti dihitung: gaji pokok ÷ pembagi × hari cuti kerja.</p>
                    @error('leave_workdays') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-7 flex justify-end gap-3">
                <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-app-layout>