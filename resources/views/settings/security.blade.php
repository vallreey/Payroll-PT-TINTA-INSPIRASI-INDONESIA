
<x-app-layout title="Keamanan Akun">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Keamanan Akun</h1>
        <p class="mt-0.5 text-xs text-gray-700">Kelola password dan keamanan akses akun Anda.</p>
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

        {{-- INFORMASI KEAMANAN --}}
        <section class="flex items-start gap-4 rounded-2xl border border-blue-100 bg-blue-50 p-5 sm:p-6">
            <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600">
                <x-icon name="key" size="size-5" />
            </div>

            <div>
                <h2 class="font-semibold text-gray-900">Lindungi Akun Anda</h2>
                <p class="mt-1 text-sm leading-6 text-gray-600">
                    Gunakan password yang kuat dan jangan membagikannya kepada orang lain.
                    Pastikan password baru berbeda dari password yang sedang digunakan.
                </p>
            </div>
        </section>

        {{-- UBAH PASSWORD --}}
        <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6">
            <div>
                <h2 class="font-semibold text-gray-900">Ubah Password</h2>
                <p class="mt-1 text-xs text-gray-500">
                    Masukkan password saat ini, lalu tentukan password baru.
                </p>
            </div>

            <form method="POST" action="{{ route('settings.security.password') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-2 block text-sm font-medium text-gray-700">
                        Password Saat Ini
                    </label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                        class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                    >

                    @error('current_password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-gray-700">
                            Password Baru
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="new-password"
                            maxlength="72"
                            required
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >

                        @error('password')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <p class="mt-1 text-xs text-gray-400">
                            Minimal 8 karakter, terdiri dari huruf dan angka.
                        </p>
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-2 block text-sm font-medium text-gray-700">
                            Konfirmasi Password Baru
                        </label>

                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            maxlength="72"
                            required
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                    </div>
                </div>

                <div class="flex justify-end border-t border-gray-100 pt-5">
                    <button
                        type="submit"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-700 px-6 text-sm font-medium text-white shadow-card hover:opacity-90"
                    >
                        <x-icon name="key" size="size-4" />
                        Simpan Password Baru
                    </button>
                </div>
            </form>
        </section>

        {{-- INFORMASI AKUN --}}
        <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-semibold text-gray-900">Informasi Akun</h2>
            <p class="mt-1 text-xs text-gray-500">
                Informasi akun yang sedang digunakan.
            </p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs text-gray-500">Email Akun</p>
                    <p class="mt-1 break-all text-sm font-medium text-gray-800">{{ $user->email }}</p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Username</p>
                    <p class="mt-1 text-sm font-medium text-gray-800">{{ $user->username ?: '-' }}</p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Jenis Akun</p>
                    <p class="mt-1 text-sm font-medium text-gray-800">
                        {{ \App\Models\User::ROLES[$user->role] ?? $user->role }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Status Akun</p>
                    <p class="mt-1 text-sm font-medium text-gray-800">
                        {{ ucfirst($user->display_status) }}
                    </p>
                </div>
            </div>
        </section>

    </div>

</x-app-layout>
