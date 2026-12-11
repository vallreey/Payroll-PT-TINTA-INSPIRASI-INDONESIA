<div class="overflow-x-auto">
    <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-[#F8FAFC] text-xs font-semibold text-[#434655]">
            <tr>
                <th scope="col" class="px-4 py-3">Karyawan</th>
                <th scope="col" class="px-4 py-3">Jabatan / Divisi</th>
                <th scope="col" class="px-4 py-3">Atasan langsung</th>
                <th scope="col" class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#E2E8F0]">
            @forelse ($employees as $employee)
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $employee->nama_lengkap }}</td>
                    <td class="px-4 py-3 text-gray-600">
                        {{ $employee->jabatan ?: 'Jabatan belum diisi' }}
                        <span class="block text-xs text-gray-400">{{ $employee->department?->nama_departemen ?? 'Divisi belum diisi' }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <form id="structure-{{ $employee->id_karyawan }}" method="POST" action="{{ route('users.structure.update', $employee) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="q" value="{{ $search }}">
                            <label class="sr-only" for="manager-{{ $employee->id_karyawan }}">Atasan {{ $employee->nama_lengkap }}</label>
                            <select id="manager-{{ $employee->id_karyawan }}" name="id_atasan"
                                    class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                                <option value="">Tanpa atasan (fallback HRD)</option>
                                @foreach ($supervisors as $supervisor)
                                    @if ($supervisor->id_karyawan !== $employee->id_karyawan)
                                        <option value="{{ $supervisor->id_karyawan }}" @selected((int) $employee->id_atasan === $supervisor->id_karyawan)>
                                            {{ $supervisor->nama_lengkap }}{{ $supervisor->jabatan ? ' ('.$supervisor->jabatan.')' : '' }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <button type="submit" form="structure-{{ $employee->id_karyawan }}"
                                class="inline-flex h-9 items-center rounded-lg bg-[#1D4ED8] px-3 text-xs font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]">
                            Simpan
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-4 py-12 text-center text-sm text-gray-500">
                        {{ $search !== '' ? 'Tidak ada karyawan aktif yang sesuai dengan pencarian.' : 'Belum ada karyawan aktif yang dapat diatur.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="border-t border-[#E2E8F0] px-4 py-4 sm:px-6">
    {{ $employees->onEachSide(1)->links('components.pagination') }}
</div>
