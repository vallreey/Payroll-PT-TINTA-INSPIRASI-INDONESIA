<x-app-layout title="Pengaturan Notifikasi">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Pengaturan Notifikasi</h1>
        <p class="mt-0.5 text-xs text-gray-700">Pilih pemberitahuan yang ingin Anda terima.</p>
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
                <h2 class="font-semibold text-gray-900">Preferensi Pemberitahuan</h2>
                <p class="mt-1 text-xs text-gray-500">Pengaturan ini berlaku untuk akun Anda.</p>
            </div>

            <form method="POST" action="{{ route('settings.notifications.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                @php
                    $items = [
                        'absensi' => ['Absensi', 'Pemberitahuan check-in, check-out, dan persetujuan absensi.'],
                        'izin_cuti' => ['Izin dan Cuti', 'Pemberitahuan pengajuan, persetujuan, dan penolakan izin atau cuti.'],
                        'penggajian' => ['Penggajian', 'Pemberitahuan klaim, persetujuan, dan pembayaran gaji.'],
                    ];
                @endphp

                @foreach ($items as $key => $item)
                    <label class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-gray-200 p-4 hover:bg-gray-50">
                        <div>
                            <p class="text-sm font-medium text-gray-800">{{ $item[0] }}</p>
                            <p class="mt-1 text-xs leading-5 text-gray-500">{{ $item[1] }}</p>
                        </div>

                        <input type="checkbox" name="{{ $key }}" value="1"
                            @checked(old($key, $notifications[$key] ?? true))
                            class="mt-1 size-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </label>
                @endforeach

                <div class="flex justify-end border-t border-gray-100 pt-5">
                    <button type="submit" class="rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-700 px-6 py-3 text-sm font-medium text-white hover:opacity-90">
                        Simpan Preferensi
                    </button>
                </div>
            </form>
        </section>
    </div>

</x-app-layout>
