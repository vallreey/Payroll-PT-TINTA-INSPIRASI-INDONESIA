<x-app-layout title="Informasi Perusahaan">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Informasi Perusahaan</h1>
        <p class="mt-0.5 text-xs text-gray-700">Kelola identitas dan informasi perusahaan.</p>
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
                <h2 class="font-semibold text-gray-900">Identitas Perusahaan</h2>
                <p class="mt-1 text-xs text-gray-500">Informasi dasar yang digunakan oleh aplikasi Payroll.</p>
            </div>

            <form method="POST" action="{{ route('settings.company.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="nama" class="mb-2 block text-sm font-medium text-gray-700">Nama Perusahaan</label>
                    <input id="nama" name="nama" type="text" required maxlength="150"
                        value="{{ old('nama', $company['nama']) }}"
                        class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    @error('nama') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-gray-700">Email Perusahaan</label>
                        <input id="email" name="email" type="email" maxlength="150"
                            value="{{ old('email', $company['email']) }}"
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="telepon" class="mb-2 block text-sm font-medium text-gray-700">Nomor Telepon</label>
                        <input id="telepon" name="telepon" type="text" maxlength="30"
                            value="{{ old('telepon', $company['telepon']) }}"
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        @error('telepon') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="website" class="mb-2 block text-sm font-medium text-gray-700">Website</label>
                    <input id="website" name="website" type="url" maxlength="200"
                        placeholder="https://contoh.com"
                        value="{{ old('website', $company['website']) }}"
                        class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    @error('website') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="alamat" class="mb-2 block text-sm font-medium text-gray-700">Alamat Perusahaan</label>
                    <textarea id="alamat" name="alamat" rows="3" maxlength="1000"
                        class="w-full rounded-lg border border-gray-300 px-3 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">{{ old('alamat', $company['alamat']) }}</textarea>
                    @error('alamat') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="deskripsi" class="mb-2 block text-sm font-medium text-gray-700">Deskripsi Perusahaan</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000"
                        placeholder="Tuliskan informasi singkat mengenai perusahaan..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">{{ old('deskripsi', $company['deskripsi']) }}</textarea>
                    @error('deskripsi') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end border-t border-gray-100 pt-5">
                    <button type="submit" class="rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-700 px-6 py-3 text-sm font-medium text-white hover:opacity-90">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>
    </div>

</x-app-layout>
