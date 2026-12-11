<x-app-layout title="Absensi Khusus">
    @php
        $selectedRoleIds = array_map('intval', (array) old('role_ids', $roles->where('attendance_special', true)->pluck('id_role')->all()));
        $selectedDepartmentIds = array_map('intval', (array) old('department_ids', $departmentIds));
        $selectedOfficeRoleIds = array_map('intval', (array) old('office_role_ids', $office['role_ids']));
        $selectedOfficeDepartmentIds = array_map('intval', (array) old('office_department_ids', $office['department_ids']));
    @endphp

    <x-slot:heading>
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Absensi Khusus</h1>
            <p class="mt-1 text-sm text-gray-500">Pilih role atau divisi yang menggunakan absensi multi-titik lokasi.</p>
        </div>
    </x-slot:heading>

    <div class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @if (session('success'))
            <div class="mb-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif

        <form action="{{ route('settings.attendance-special.update') }}" method="POST">
            @csrf
            @method('PUT')

            <fieldset>
                <legend class="text-sm font-medium text-gray-900">Role dengan absensi khusus</legend>
                <p class="mt-1 text-sm text-gray-500">Pengguna dengan role yang dipilih dapat mencatat absensi di setiap lokasi tujuan penugasan.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($roles as $role)
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50">
                            <input type="checkbox" name="role_ids[]" value="{{ $role->id_role }}"
                                   @checked(in_array((int) $role->id_role, $selectedRoleIds, true))
                                   class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>
                                <span class="block text-sm font-semibold text-gray-800">{{ $role->nama_role }}</span>
                                <span class="mt-1 block text-xs text-gray-500">Satu absensi untuk setiap lokasi tujuan pada hari yang sama.</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('role_ids')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('role_ids.*')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            </fieldset>

            <fieldset class="mt-6 border-t border-gray-100 pt-6">
                <legend class="text-sm font-medium text-gray-900">Divisi dengan absensi khusus</legend>
                <p class="mt-1 text-sm text-gray-500">Semua karyawan pada divisi yang dipilih dapat mencatat absensi multi-titik.</p>

                @if ($departments->isEmpty())
                    <p class="mt-4 rounded-lg border border-dashed border-gray-200 px-4 py-6 text-center text-sm text-gray-500">Belum ada divisi.</p>
                @else
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($departments as $department)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50">
                                <input type="checkbox" name="department_ids[]" value="{{ $department->id_departemen }}"
                                       @checked(in_array((int) $department->id_departemen, $selectedDepartmentIds, true))
                                       class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm font-semibold text-gray-800">{{ $department->nama_departemen }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
                @error('department_ids')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('department_ids.*')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            </fieldset>

            <fieldset class="mt-6 border-t border-gray-100 pt-6">
                <legend class="text-sm font-medium text-gray-900">Lokasi absensi wajib di kantor</legend>
                <p class="mt-1 text-sm text-gray-500">Pilih role atau divisi yang wajib absen dalam radius lokasi kantor.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="office_latitude" class="mb-2 block text-xs font-medium text-gray-700">Latitude kantor</label>
                        <input id="office_latitude" type="number" step="any" name="office_latitude" value="{{ old('office_latitude', $office['latitude']) }}" class="h-11 w-full rounded-lg border-gray-300 text-sm" placeholder="-6.2000000">
                        @error('office_latitude')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="office_longitude" class="mb-2 block text-xs font-medium text-gray-700">Longitude kantor</label>
                        <input id="office_longitude" type="number" step="any" name="office_longitude" value="{{ old('office_longitude', $office['longitude']) }}" class="h-11 w-full rounded-lg border-gray-300 text-sm" placeholder="106.8166667">
                        @error('office_longitude')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="office_radius_meters" class="mb-2 block text-xs font-medium text-gray-700">Radius (meter)</label>
                        <input id="office_radius_meters" type="number" min="10" max="10000" name="office_radius_meters" value="{{ old('office_radius_meters', $office['radius_meters'] ?? 100) }}" class="h-11 w-full rounded-lg border-gray-300 text-sm">
                        @error('office_radius_meters')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium text-gray-700">Role kantor</p>
                        <div class="mt-2 max-h-48 space-y-2 overflow-y-auto rounded-lg border border-gray-200 p-3">
                            @foreach ($roles as $role)
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="office_role_ids[]" value="{{ $role->id_role }}" @checked(in_array((int) $role->id_role, $selectedOfficeRoleIds, true)) class="rounded border-gray-300 text-blue-600">
                                    {{ $role->nama_role }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-700">Divisi kantor</p>
                        <div class="mt-2 max-h-48 space-y-2 overflow-y-auto rounded-lg border border-gray-200 p-3">
                            @foreach ($departments as $department)
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="office_department_ids[]" value="{{ $department->id_departemen }}" @checked(in_array((int) $department->id_departemen, $selectedOfficeDepartmentIds, true)) class="rounded border-gray-300 text-blue-600">
                                    {{ $department->nama_departemen }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </fieldset>

            <div class="mt-7 flex justify-end gap-3">
                <a href="{{ route('settings.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</x-app-layout>
