<x-app-layout title="Pengaturan Izin & Cuti">
    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Pengaturan Izin &amp; Cuti</h1>
        <p class="mt-0.5 text-xs text-gray-700">Atur jenis pengajuan, kategori, kuota tahunan, dan batas pengajuan.</p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="space-y-6">
        <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6" aria-labelledby="general-settings">
            <h2 id="general-settings" class="text-base font-semibold text-gray-900">Aturan umum</h2>
            <p class="mt-1 text-xs text-gray-500">Kuota default digunakan jika tidak ada kuota khusus untuk role atau karyawan.</p>

            <form method="POST" action="{{ route('settings.leaves.update') }}" class="mt-5">
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-field name="kuota_tahunan_default" label="Kuota cuti tahunan default (hari)" required>
                        <input id="kuota_tahunan_default" name="kuota_tahunan_default" type="number" min="0" max="365" value="{{ old('kuota_tahunan_default', $settings->kuota_tahunan_default) }}" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
                    </x-field>
                    <x-field name="batas_hari_mundur" label="Batas pengajuan mundur (hari)" required>
                        <input id="batas_hari_mundur" name="batas_hari_mundur" type="number" min="0" max="365" value="{{ old('batas_hari_mundur', $settings->batas_hari_mundur) }}" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
                    </x-field>
                    <x-field name="batas_rentang_hari" label="Rentang maksimal pengajuan (hari kalender)" required>
                        <input id="batas_rentang_hari" name="batas_rentang_hari" type="number" min="1" max="365" value="{{ old('batas_rentang_hari', $settings->batas_rentang_hari) }}" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
                    </x-field>
                    <x-field name="ukuran_dokumen_maks_kb" label="Ukuran lampiran maksimal (KB)" required>
                        <input id="ukuran_dokumen_maks_kb" name="ukuran_dokumen_maks_kb" type="number" min="1" max="20480" value="{{ old('ukuran_dokumen_maks_kb', $settings->ukuran_dokumen_maks_kb) }}" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
                    </x-field>
                </div>
                <div class="mt-5 flex justify-end">
                    <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan aturan</button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6" aria-labelledby="special-quotas">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="special-quotas" class="text-base font-semibold text-gray-900">Kuota cuti khusus</h2>
                    <p class="mt-1 text-xs text-gray-500">Pengecualian kuota untuk role atau karyawan tertentu. Kuota karyawan mengalahkan kuota role; jika tidak ada, sistem memakai kuota default.</p>
                </div>
            </div>

            @php($roleQuotas = $settings->kuota_berdasarkan_role ?? [])
            @if ($roleQuotas !== [] || $customQuotaEmployees->isNotEmpty())
                <div class="mt-4 divide-y divide-gray-100 rounded-xl border border-gray-200">
                    @foreach ($roleQuotas as $role => $quota)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $roles[$role] ?? $role }}</p>
                                <p class="text-xs text-gray-500">Role · {{ $quota }} hari per tahun</p>
                            </div>
                            <form method="POST" action="{{ route('settings.leaves.quotas.roles.destroy', $role) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                    @foreach ($customQuotaEmployees as $employee)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $employee->nama_lengkap }}</p>
                                <p class="text-xs text-gray-500">Karyawan · {{ $employee->nik }} · {{ $employee->kuota_cuti_tahunan }} hari per tahun</p>
                            </div>
                            <form method="POST" action="{{ route('settings.leaves.quotas.employees.destroy', $employee) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <details class="mt-5 rounded-xl border border-gray-200">
                <summary class="cursor-pointer px-4 py-3 text-sm font-medium text-blue-700">Tambah atau perbarui kuota khusus</summary>
                <div class="grid gap-5 border-t border-gray-100 p-4 lg:grid-cols-2">
                    <form method="POST" action="{{ route('settings.leaves.quotas.roles.store') }}" class="space-y-3">
                        @csrf
                        <h3 class="text-sm font-semibold text-gray-900">Berdasarkan role</h3>
                        <x-field name="role" label="Role" required>
                            <select id="quota-role" name="role" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
                                @foreach ($roles as $role => $label)
                                    <option value="{{ $role }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field name="kuota" label="Kuota tahunan (hari)" required>
                            <input id="quota-role-value" name="kuota" type="number" min="0" max="365" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
                        </x-field>
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Simpan kuota role</button>
                    </form>

                    <form method="POST" action="{{ route('settings.leaves.quotas.employees.store') }}" class="space-y-3">
                        @csrf
                        <h3 class="text-sm font-semibold text-gray-900">Berdasarkan karyawan</h3>
                        <x-field name="employee_id" label="Karyawan" required>
                            <select id="quota-employee" name="employee_id" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id_karyawan }}">{{ $employee->nama_lengkap }} · {{ $employee->nik }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field name="kuota" label="Kuota tahunan (hari)" required>
                            <input id="quota-employee-value" name="kuota" type="number" min="0" max="365" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm">
                        </x-field>
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Simpan kuota karyawan</button>
                    </form>
                </div>
            </details>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-card sm:p-6" aria-labelledby="add-type">
            <h2 id="add-type" class="text-base font-semibold text-gray-900">Tambah jenis pengajuan</h2>
            <form method="POST" action="{{ route('settings.leaves.types.store') }}" class="mt-4 flex flex-wrap items-end gap-4">
                @csrf
                <x-field name="nama" label="Nama jenis" id="new-leave-type-name" required class="min-w-56 flex-1">
                    <input id="new-leave-type-name" name="nama" type="text" maxlength="100" required class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm" placeholder="Contoh: Izin Dinas">
                </x-field>
                <button type="submit" class="h-11 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-700">Tambah jenis</button>
            </form>
            <p class="mt-2 text-xs text-gray-500">Jenis baru dibuat dengan kategori opsional. Tambahkan kategorinya terlebih dahulu, lalu aktifkan kewajiban kategori jika diperlukan.</p>
        </section>

        @forelse ($types as $type)
            @include('settings.partials.leave-type-card', ['type' => $type])
        @empty
            <p class="rounded-2xl bg-white px-5 py-4 text-sm text-gray-500 shadow-card">Belum ada jenis pengajuan aktif.</p>
        @endforelse

        @if ($inactiveTypes->isNotEmpty())
            <details class="rounded-2xl bg-white p-5 shadow-card sm:p-6">
                <summary class="cursor-pointer text-base font-semibold text-gray-900">Riwayat jenis nonaktif ({{ $inactiveTypes->count() }})</summary>
                <p class="mt-2 text-xs text-gray-500">Jenis nonaktif disimpan agar riwayat pengajuan lama tetap bisa dilihat. Buka jenis untuk mengaktifkannya kembali.</p>
                <div class="mt-5 space-y-6">
                    @foreach ($inactiveTypes as $type)
                        @include('settings.partials.leave-type-card', ['type' => $type])
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</x-app-layout>
