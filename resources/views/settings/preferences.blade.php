<x-app-layout title="Preferensi Aplikasi">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Preferensi Aplikasi</h1>
        <p class="mt-0.5 text-xs text-gray-700">Sesuaikan pengalaman penggunaan aplikasi Payroll.</p>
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
                <h2 class="font-semibold text-gray-900">Tampilan Aplikasi</h2>
                <p class="mt-1 text-xs text-gray-500">Atur kerapatan tampilan dan konfirmasi tindakan akun.</p>
            </div>

            <form method="POST" action="{{ route('settings.preferences.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <label for="tampilan" class="mb-2 block text-sm font-medium text-gray-700">
                        Kerapatan Tampilan
                    </label>

                    <select id="tampilan" name="tampilan"
                        class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="normal" @selected(old('tampilan', $preferences['tampilan']) === 'normal')>
                            Normal
                        </option>
                        <option value="ringkas" @selected(old('tampilan', $preferences['tampilan']) === 'ringkas')>
                            Ringkas
                        </option>
                    </select>

                    <p class="mt-1 text-xs text-gray-400">
                        Mode ringkas menggunakan ukuran teks dasar yang lebih kecil.
                    </p>
                    @error('tampilan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-start justify-between gap-4 rounded-xl border border-gray-200 p-4">
                    <div>
                        <p class="text-sm font-medium text-gray-800">Konfirmasi sebelum logout</p>
                        <p class="mt-1 text-xs text-gray-500">
                            Tampilkan konfirmasi sebelum keluar dari akun.
                        </p>
                    </div>

                    <input type="checkbox" name="konfirmasi_logout" value="1"
                        @checked(old('konfirmasi_logout', $preferences['konfirmasi_logout']))
                        class="mt-1 size-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                </div>

                <div class="flex justify-end border-t border-gray-100 pt-5">
                    <button type="submit" class="rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-700 px-6 py-3 text-sm font-medium text-white hover:opacity-90">
                        Simpan Preferensi
                    </button>
                </div>
            </form>
        </section>
    </div>

</x-app-layout