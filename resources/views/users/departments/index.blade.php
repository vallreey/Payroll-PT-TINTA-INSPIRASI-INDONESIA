<x-app-layout title="Manajemen Divisi">
    <x-slot:heading>
        <h1 class="font-display text-xl font-semibold text-[#1A1B23] sm:text-2xl">Manajemen Divisi</h1>
        <p class="mt-0.5 text-xs text-[#64748B]">Kelola divisi dan supervisor yang menerima persetujuan jika atasan langsung tidak tersedia.</p>
    </x-slot:heading>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    @if ($errors->has('target_department_id'))
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('target_department_id') }}</div>
    @endif

    <section class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-base font-semibold text-[#1A1B23]">Daftar divisi</h2>
                <p class="mt-1 text-xs text-[#64748B]">Atasan langsung karyawan tetap menjadi tujuan persetujuan pertama.</p>
            </div>
            <a href="{{ route('users.departments.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#1D4ED8] px-4 text-sm font-semibold text-white hover:bg-blue-800">
                <x-icon name="plus" size="size-4" /> Tambah divisi
            </a>
        </div>

        @if ($departments->isEmpty())
            <p class="rounded-lg border border-dashed border-[#CBD5E1] px-4 py-10 text-center text-sm text-[#64748B]">Belum ada divisi.</p>
        @else
            <div class="divide-y divide-[#E2E8F0]">
                @foreach ($departments as $department)
                    <article class="grid gap-4 py-5 first:pt-0 last:pb-0 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.8fr)]">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-[#1A1B23]">{{ $department->nama_departemen }}</h3>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-[#475569]">{{ $department->employees_count }} karyawan</span>
                            </div>
                            <p class="mt-1 whitespace-pre-line text-sm text-[#64748B]">{{ $department->deskripsi ?: 'Belum ada deskripsi.' }}</p>
                            <div class="mt-3">
                                <p class="text-xs font-semibold text-[#334155]">Supervisor divisi ({{ $department->supervisors_count }})</p>
                                @if ($department->supervisors->isEmpty())
                                    <p class="mt-1 text-xs text-amber-700">Belum ditentukan; pengajuan tanpa atasan langsung akan diteruskan ke HRD.</p>
                                @else
                                    <ul class="mt-1 flex flex-wrap gap-1.5">
                                        @foreach ($department->supervisors as $supervisor)
                                            <li class="rounded-full border border-blue-100 bg-blue-50 px-2.5 py-1 text-xs text-blue-800">
                                                {{ $supervisor->nama_lengkap }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-col justify-center gap-3 lg:items-end">
                            <a href="{{ route('users.departments.edit', $department) }}" class="inline-flex min-h-9 w-fit items-center rounded-lg border border-[#CBD5E1] px-3 text-xs font-semibold text-[#334155] hover:bg-slate-50">Edit divisi &amp; supervisor</a>
                            <form method="POST" action="{{ route('users.departments.destroy', $department) }}" class="w-full max-w-sm space-y-2" onsubmit="return confirm('Hapus divisi {{ e($department->nama_departemen) }}?')">
                                @csrf
                                @method('DELETE')
                                @if ($department->employees_count > 0)
                                    <label for="destination-{{ $department->id_departemen }}" class="block text-xs font-medium text-[#475569]">
                                        Pindahkan {{ $department->employees_count }} karyawan ke
                                    </label>
                                    <select id="destination-{{ $department->id_departemen }}" name="target_department_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                                        <option value="">Pilih divisi tujuan</option>
                                        @foreach ($departments as $destination)
                                            @if ($destination->id_departemen !== $department->id_departemen)
                                                <option value="{{ $destination->id_departemen }}">{{ $destination->nama_departemen }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    @if ($departments->count() < 2)
                                        <p class="text-xs text-amber-700">Tambahkan divisi tujuan sebelum menghapus divisi ini.</p>
                                    @endif
                                @endif
                                <button type="submit" @disabled($department->employees_count > 0 && $departments->count() < 2) class="inline-flex min-h-9 items-center rounded-lg border border-red-200 px-3 text-xs font-semibold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50">
                                    Hapus divisi
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <div class="mt-4">
        <a href="{{ route('users.index') }}" class="text-sm font-medium text-[#1D4ED8] hover:underline">Kembali ke Manajemen Pengguna</a>
    </div>
</x-app-layout>
