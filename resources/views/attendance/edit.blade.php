@php
    $input = 'h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500';
    $statusLabel = $attendance->status === 'terlambat' ? 'Late' : 'On-Time';
    $statusColor = $attendance->status === 'terlambat'
        ? 'border-red-200 bg-red-50 text-red-700'
        : 'border-green-200 bg-green-50 text-green-700';
    $approvalStatusLabel = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ][$attendance->status_persetujuan];
    $dateLabel = \Carbon\CarbonImmutable::parse($attendance->tanggal)->locale('id')->translatedFormat('j F Y');
    $select = $input.' appearance-none pr-9';
@endphp

<x-app-layout title="Edit Absensi">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Edit Absensi</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $attendance->employee?->nama_lengkap }} · {{ $dateLabel }}</p>
        </div>
    </x-slot:heading>

    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            Periksa kembali waktu check-in dan check-out.
        </div>
    @endif

    <form method="POST" action="{{ route('attendance.update', $attendance) }}" class="mx-auto max-w-3xl space-y-5">
        @csrf
        @method('PUT')

        <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6" aria-labelledby="attendance-edit-title">
            <h2 id="attendance-edit-title" class="text-base font-semibold text-gray-900">Waktu kehadiran</h2>
            <p class="mt-1 text-xs text-gray-500">Ubah waktu check-in atau check-out untuk {{ $attendance->employee?->nama_lengkap }}.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-field name="jam_masuk" label="Check-in" required hint="Status terlambat akan dihitung otomatis saat disimpan.">
                    <input id="jam_masuk" name="jam_masuk" type="time" step="60" required
                           value="{{ old('jam_masuk', substr($attendance->jam_masuk, 0, 5)) }}"
                           class="{{ $input }}">
                </x-field>

                <x-field name="jam_keluar" label="Check-out" hint="Kosongkan jika belum ada waktu check-out.">
                    <input id="jam_keluar" name="jam_keluar" type="time" step="60"
                           value="{{ old('jam_keluar', $attendance->jam_keluar ? substr($attendance->jam_keluar, 0, 5) : '') }}"
                           class="{{ $input }}">
                </x-field>

                <x-field name="status_persetujuan" label="Status persetujuan" hint="Tidak diubah jika dibiarkan pada pilihan awal. Perubahan status akan dikirim ke karyawan.">
                    <div class="relative">
                        <select id="status_persetujuan" name="status_persetujuan" class="{{ $select }}">
                            <option value="">Tidak diubah ({{ $approvalStatusLabel }})</option>
                            <option value="approved" @selected(old('status_persetujuan') === 'approved')>Diterima</option>
                            <option value="rejected" @selected(old('status_persetujuan') === 'rejected')>Ditolak</option>
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-gray-500">
                            <x-icon name="chevron-down" size="size-4" />
                        </span>
                    </div>
                </x-field>
            </div>

            <div class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4">
                <p class="text-xs font-medium text-gray-600">Status kehadiran saat ini</p>
                <span class="mt-2 inline-flex rounded-md border px-3 py-1 text-xs font-medium {{ $statusColor }}">{{ $statusLabel }}</span>
                <p class="mt-2 text-xs text-gray-500">Status akan mengikuti jam check-in dan toleransi keterlambatan yang berlaku.</p>
            </div>
        </section>

        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
            <a href="{{ route('attendance.index', ['date' => $attendance->tanggal]) }}"
               class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#1D4ED8] px-5 text-sm font-semibold text-white shadow-sm hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                <x-icon name="check" size="size-4" /> Simpan perubahan
            </button>
        </div>
    </form>
</x-app-layout>
