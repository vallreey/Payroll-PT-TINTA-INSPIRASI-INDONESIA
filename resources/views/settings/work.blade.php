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

            <div class="mt-6">
                <label class="mb-1 block text-sm font-medium">Jadwal per Hari</label>
                <p class="mb-3 text-xs text-gray-500">Pilih hari kerja dan atur jam masuk serta pulang untuk masing-masing hari.</p>
                @php
                    $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
                    $selectedDays = array_map('intval', (array) old('work_days', $work['work_days'] ?? [1, 2, 3, 4, 5]));
                @endphp

                <div class="space-y-3">
                    @foreach ($days as $number => $day)
                        @php
                            $daySchedule = $work['daily_schedules'][$number] ?? ['work_start' => $work['work_start'], 'work_end' => $work['work_end']];
                        @endphp
                        <div class="grid items-end gap-3 rounded-lg border border-gray-200 p-3 sm:grid-cols-[120px_1fr_1fr]">
                            <label class="flex items-center gap-2 pb-2 text-sm font-medium">
                                <input type="checkbox" name="work_days[]" value="{{ $number }}" @checked(in_array($number, $selectedDays, true)) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                {{ $day }}
                            </label>
                            <div>
                                <label for="work_start_{{ $number }}" class="mb-1 block text-xs text-gray-500">Jam Masuk</label>
                                <input id="work_start_{{ $number }}" type="time" name="daily_schedules[{{ $number }}][work_start]" value="{{ old('daily_schedules.'.$number.'.work_start', $daySchedule['work_start']) }}" required class="w-full rounded-lg border-gray-300 text-sm">
                                @error('daily_schedules.'.$number.'.work_start') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="work_end_{{ $number }}" class="mb-1 block text-xs text-gray-500">Jam Pulang</label>
                                <input id="work_end_{{ $number }}" type="time" name="daily_schedules[{{ $number }}][work_end]" value="{{ old('daily_schedules.'.$number.'.work_end', $daySchedule['work_end']) }}" required class="w-full rounded-lg border-gray-300 text-sm">
                                @error('daily_schedules.'.$number.'.work_end') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('work_days') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('daily_schedules') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium">Toleransi Keterlambatan</label>
                    <input type="number" name="late_tolerance_minutes" min="0" max="180" value="{{ old('late_tolerance_minutes', $work['late_tolerance_minutes'] ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Menit setelah jam masuk hari tersebut yang masih dihitung tepat waktu.</p>
                    @error('late_tolerance_minutes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="rounded-lg border border-gray-200 p-4">
                    <label class="flex cursor-pointer items-start gap-3 text-sm font-medium text-gray-800">
                        <input type="hidden" name="auto_approve_on_time" value="0">
                        <input type="checkbox" name="auto_approve_on_time" value="1"
                               @checked((bool) old('auto_approve_on_time', $work['auto_approve_on_time']))
                               class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span>Setujui otomatis absensi tepat waktu</span>
                    </label>
                    <p class="mt-2 text-xs text-gray-500">Jika aktif, absensi dalam batas waktu langsung berstatus disetujui. Absensi terlambat tetap menunggu persetujuan.</p>
                    @error('auto_approve_on_time') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium">Batas Menit Absen Lebih Awal</label>
                    <input type="number" name="early_minutes" min="0" max="180" value="{{ old('early_minutes', $work['early_minutes'] ?? 30) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Contoh: 30 menit sebelum jam masuk hari tersebut.</p>
                    @error('early_minutes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6 grid gap-5 border-t border-gray-100 pt-6 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium">Tanggal Cutoff Penggajian</label>
                    <input type="number" name="cutoff_day" min="1" max="28" value="{{ old('cutoff_day', $payroll['cutoff_day'] ?? 25) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Hari akhir cutoff; periode dihitung dari sehari setelah cutoff sebelumnya sampai tanggal ini.</p>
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