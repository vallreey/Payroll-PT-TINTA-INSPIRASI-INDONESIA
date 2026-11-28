<x-app-layout title="Keamanan Akun">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Keamanan Akun</h1>
            <p class="mt-1 text-sm text-gray-500">Kelola keamanan akun Anda.</p>
        </div>
    </x-slot:heading>

    <div class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="font-semibold text-gray-900">Ubah Password</h2>
        <p class="mt-1 text-sm text-gray-500">Gunakan password yang kuat untuk menjaga keamanan akun.</p>

        @if (session('success'))
            <div class="mt-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('settings.security.password') }}" method="POST" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="mb-2 block text-sm font-medium">Password Saat Ini</label>
                <input type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium">Password Baru</label>
                <input type="password" name="password" required autocomplete="new-password" class="w-full rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium">Konfirmasi Password Baru</label>
                <input type="password" name="password_confirmation" required autocomplete="new-password" class="w-full rounded-lg border-gray-300 text-sm">
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Perbarui Password</button>
            </div>
        </form>
    </div>
</x-app-layout>