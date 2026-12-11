<x-app-layout title="Pengaturan Notifikasi">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Pengaturan Notifikasi</h1>
            <p class="mt-1 text-sm text-gray-500">Pilih jenis notifikasi yang ingin diterima.</p>
        </div>
    </x-slot:heading>

    <div class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @if (session('success'))
            <div class="mb-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        <form action="{{ route('settings.notifications.update') }}" method="POST">
            @csrf
            @method('PUT')

            @php
                $items = [
                    'attendance' => ['Absensi', 'Informasi terkait kehadiran dan keterlambatan.'],
                    'leave' => ['Izin dan Cuti', 'Informasi pengajuan dan persetujuan izin atau cuti.'],
                    'payroll' => ['Penggajian', 'Informasi terkait penggajian dan slip gaji.'],
                    'system' => ['Informasi Sistem', 'Pemberitahuan umum mengenai aplikasi.'],
                ];
            @endphp

            <div class="divide-y divide-gray-100">
                @foreach ($items as $key => $item)
                    <label class="flex cursor-pointer items-center justify-between gap-4 py-5">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $item[0] }}</p>
                            <p class="mt-1 text-sm text-gray-500">{{ $item[1] }}</p>
                        </div>
                        <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $notifications[$key] ?? true)) class="size-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </label>
                @endforeach
            </div>

            <div class="mt-7 flex justify-end gap-3">
                <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-app-layout>