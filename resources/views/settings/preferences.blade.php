<x-app-layout title="Preferensi Aplikasi">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Preferensi Aplikasi</h1>
            <p class="mt-1 text-sm text-gray-500">Sesuaikan preferensi penggunaan aplikasi.</p>
        </div>
    </x-slot:heading>

    <div class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @if (session('success'))
            <div class="mb-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        <form action="{{ route('settings.preferences.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <div>
                    <label class="mb-2 block text-sm font-medium">Bahasa Aplikasi</label>
                    <select name="language" class="w-full rounded-lg border-gray-300 text-sm sm:max-w-sm">
                        <option value="id" @selected(old('language', $preferences['language'] ?? 'id') === 'id')>Bahasa Indonesia</option>
                        <option value="en" @selected(old('language', $preferences['language'] ?? 'id') === 'en')>English</option>
                    </select>
                    @error('language') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Jumlah Data per Halaman</label>
                    <select name="items_per_page" class="w-full rounded-lg border-gray-300 text-sm sm:max-w-sm">
                        @foreach ([10, 25, 50] as $amount)
                            <option value="{{ $amount }}" @selected((int) old('items_per_page', $preferences['items_per_page'] ?? 10) === $amount)>{{ $amount }} data</option>
                        @endforeach
                    </select>
                    @error('items_per_page') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-7 flex justify-end gap-3">
                <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-app-layout>