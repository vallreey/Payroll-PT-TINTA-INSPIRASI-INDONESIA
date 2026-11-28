<x-app-layout title="Profil Akun">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Profil Akun</h1>
        <p class="mt-0.5 text-xs text-gray-700">
            Kelola informasi akun, data pribadi, dan informasi kepegawaian Anda.
        </p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            Ada beberapa isian yang perlu diperbaiki. Silakan periksa kembali formulir.
        </div>
    @endif

    <div class="mx-auto max-w-4xl space-y-6">

        {{-- INFORMASI PROFIL --}}
        <form method="POST" action="{{ route('profile.update') }}"
              enctype="multipart/form-data" class="space-y-6">

            @csrf
            @method('PUT')

            {{-- FOTO PROFIL --}}
            <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6">
                <h2 class="font-semibold text-gray-900">Foto Profil</h2>
                <p class="mt-1 text-xs text-gray-500">Foto yang digunakan sebagai identitas akun Anda.</p>
                <div class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-center">
                    <div style="width: 80px; height: 80px; min-width: 80px; flex-shrink: 0; overflow: hidden; border-radius: 50%; border: 1px solid #e5e7eb; background: #f9fafb; display: flex; align-items: center; justify-content: center;">

                        @if ($user->foto_profil)
                            <img
                                src="{{ asset('storage/'.ltrim($user->foto_profil, '/')) }}"
                                alt="Foto Profil"
                                style="display: block; width: 100%; height: 100%; max-width: none; object-fit: cover;"
                            >
                        @else
                            <x-avatar :name="$user->nama_tampil" size="size-20" />
                        @endif
                    </div>
                    <div class="flex-1">
                        <label for="foto_profil" class="mb-2 block text-sm font-medium text-gray-700">
                            Unggah Foto Baru
                        </label>

                        <input
                            type="file"
                            id="foto_profil"
                            name="foto_profil"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="block max-w-fit text-sm text-gray-600 file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100"
                        >

                        <p class="mt-2 text-xs text-gray-400">
                            Format JPG, JPEG, PNG, WEBP. Maksimal 2 MB.
                        </p>

                        @error('foto_profil')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </section>

            {{-- INFORMASI AKUN --}}
            <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6">
                <h2 class="font-semibold text-gray-900">Informasi Akun</h2>
                <p class="mt-1 text-xs text-gray-500">Informasi login yang digunakan untuk mengakses aplikasi.</p>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">

                    <div>
                        <label for="username" class="mb-2 block text-sm font-medium text-gray-700">
                            Username
                        </label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="{{ old('username', $user->username) }}"
                            maxlength="100"
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >

                        @error('username')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-gray-700">
                            Email
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            maxlength="150"
                            required
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >

                        @error('email')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Role Pengguna
                        </label>

                        <input
                            type="text"
                            value="{{ \App\Models\User::ROLES[$user->role] ?? $user->role }}"
                            readonly
                            class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-500"
                        >
                        <p class="mt-1 text-xs text-gray-400">Role hanya dapat diubah oleh Super Admin melalui Manajemen Pengguna.</p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Status Akun
                        </label>

                        <div class="flex h-11 items-center">
                            <span class="rounded-full px-3 py-1 text-xs font-medium {{ $user->display_status === 'aktif' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ ucfirst($user->display_status) }}
                            </span>
                        </div>
                    </div>

                </div>
            </section>

            {{-- INFORMASI PRIBADI --}}
            @if ($user->employee)
                <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6">
                    <h2 class="font-semibold text-gray-900">Informasi Pribadi</h2>
                    <p class="mt-1 text-xs text-gray-500">Informasi identitas dan kontak pribadi Anda.</p>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">

                        <div class="sm:col-span-2">
                            <label for="nama_lengkap" class="mb-2 block text-sm font-medium text-gray-700">
                                Nama Lengkap
                            </label>

                            <input
                                type="text"
                                id="nama_lengkap"
                                name="nama_lengkap"
                                value="{{ old('nama_lengkap', $user->employee->nama_lengkap) }}"
                                maxlength="150"
                                required
                                class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            >

                            @error('nama_lengkap')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                NIK / Employee ID
                            </label>

                            <input
                                type="text"
                                value="{{ $user->employee->nik }}"
                                readonly
                                class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-500"
                            >
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Jabatan
                            </label>

                            <input
                                type="text"
                                value="{{ $user->employee->jabatan ?? '-' }}"
                                readonly
                                class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-500"
                            >
                        </div>

                        <div>
                            <label for="no_telepon" class="mb-2 block text-sm font-medium text-gray-700">
                                Nomor Telepon
                            </label>

                            <input
                                type="tel"
                                id="no_telepon"
                                name="no_telepon"
                                value="{{ old('no_telepon', $user->employee->no_telepon) }}"
                                maxlength="20"
                                placeholder="Masukkan nomor telepon"
                                class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            >

                            @error('no_telepon')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="alamat" class="mb-2 block text-sm font-medium text-gray-700">
                                Alamat
                            </label>

                            <textarea
                                id="alamat"
                                name="alamat"
                                rows="3"
                                maxlength="2000"
                                placeholder="Masukkan alamat tempat tinggal"
                                class="w-full rounded-lg border border-gray-300 px-3 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            >{{ old('alamat', $user->employee->alamat) }}</textarea>

                            @error('alamat')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        {{-- INFORMASI KEPEGAWAIAN --}}
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Departemen
                            </label>
                            <input
                                type="text"
                                value="{{ $user->employee->department?->nama_departemen ?? '-' }}"
                                readonly
                                class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-500"
                            >
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Status Kepegawaian
                            </label>
                            <input
                                type="text"
                                value="{{ [
                                    'tetap' => 'Tetap',
                                    'kontrak' => 'Kontrak',
                                    'percobaan' => 'Percobaan',
                                ][$user->employee->status_kepegawaian] ?? '-' }}"
                                readonly
                                class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-500"
                            >
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Tanggal Bergabung
                            </label>
                            <input
                                type="text"
                                value="{{ $user->employee->tanggal_masuk?->format('d/m/Y') ?? '-' }}"
                                readonly
                                class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-500"
                            >
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Atasan Langsung
                            </label>
                            <input
                                type="text"
                                value="{{ $user->employee->supervisor?->nama_lengkap ?? '-' }}"
                                readonly
                                class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-500"
                            >
                        </div>
                    </div>
                </section>
            @endif

            {{-- TOMBOL SIMPAN --}}
            <div class="flex justify-end gap-3">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex h-11 items-center justify-center rounded-xl border border-gray-300 bg-white px-5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Batal
                </a>

                <button type="submit"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-700 px-6 text-sm font-medium text-white shadow-card hover:opacity-90">
                    <x-icon name="check" size="size-4" />
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

</x-app-layout>
