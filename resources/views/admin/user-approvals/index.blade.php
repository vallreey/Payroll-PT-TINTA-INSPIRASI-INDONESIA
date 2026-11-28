<x-app-layout title="Persetujuan Akun">

    <x-slot:heading>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Persetujuan Pendaftaran Akun</h1>
        <p class="mt-0.5 text-xs text-gray-700">Setujui atau tolak akun karyawan yang baru mendaftar.</p>
    </x-slot:heading>

    {{-- Tabs status --}}
    <nav aria-label="Status persetujuan akun" class="mt-6 flex gap-1 overflow-x-auto border-b border-gray-200 sm:gap-2">
        @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $key => $label)
            <a href="{{ route('admin.user-approvals.index', ['status' => $key]) }}"
               class="flex min-h-11 shrink-0 items-center border-b-2 px-3 text-sm font-medium transition sm:px-4
                      {{ $status === $key ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                {{ $label }}
                <span class="ml-1 text-xs text-gray-400">({{ $counts[$key] }})</span>
            </a>
        @endforeach
    </nav>

    {{-- Kartu untuk ponsel dan tablet --}}
    <div class="mt-6 space-y-3 xl:hidden">
        @forelse ($users as $user)
            <article class="rounded-2xl border border-gray-200 bg-white p-4 shadow-card sm:p-5">
                <div class="min-w-0">
                    <h2 class="wrap-break-word font-semibold text-gray-900">{{ $user->name }}</h2>
                    <p class="mt-1 break-all text-sm text-gray-600">{{ $user->email }}</p>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-gray-100 pt-3 text-sm">
                    <div class="min-w-0">
                        <dt class="text-xs text-gray-500">NIK</dt>
                        <dd class="mt-0.5 wrap-break-word text-gray-800">{{ $user->employee->nik ?? '-' }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-gray-500">Tanggal daftar</dt>
                        <dd class="mt-0.5 wrap-break-word text-gray-800">{{ $user->created_at->format('d M Y H:i') }}</dd>
                    </div>
                    @if ($status !== 'pending')
                        <div class="col-span-2 min-w-0">
                            <dt class="text-xs text-gray-500">Diproses oleh</dt>
                            <dd class="mt-0.5 wrap-break-word text-gray-800">
                                {{ $user->approvedBy?->name ?? '-' }}
                                @if ($user->approved_at)
                                    <span class="block text-xs text-gray-500">{{ $user->approved_at->format('d M Y H:i') }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>

                @if ($status === 'pending')
                    <div class="mt-4 flex gap-2 border-t border-gray-100 pt-3">
                        <form method="POST" action="{{ route('admin.user-approvals.approve', $user) }}" class="flex-1"
                              onsubmit="return confirm('Setujui akun {{ $user->name }}?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="min-h-11 w-full rounded-lg border border-green-200 bg-green-50 px-3 text-sm font-medium text-green-700 transition hover:bg-green-100">
                                Setujui
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.user-approvals.reject', $user) }}" class="flex-1"
                              onsubmit="return confirm('Tolak akun {{ $user->name }}?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="min-h-11 w-full rounded-lg border border-red-200 bg-red-50 px-3 text-sm font-medium text-red-700 transition hover:bg-red-100">
                                Tolak
                            </button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-gray-200 bg-white px-5 py-10 text-center text-sm text-gray-500">
                Tidak ada akun dengan status ini.
            </div>
        @endforelse
    </div>

    {{-- Tabel untuk layar desktop --}}
    <div class="mt-6 hidden overflow-x-auto rounded-2xl border border-gray-200 bg-white xl:block">
        <table class="w-full min-w-225 text-left text-sm">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th scope="col" class="px-5 py-3">Nama</th>
                    <th scope="col" class="px-5 py-3">NIK</th>
                    <th scope="col" class="px-5 py-3">Email</th>
                    <th scope="col" class="px-5 py-3">Tanggal Daftar</th>
                    @if ($status !== 'pending')
                        <th scope="col" class="px-5 py-3">Diproses Oleh</th>
                    @endif
                    @if ($status === 'pending')
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-5 py-3.5 font-medium text-gray-800">{{ $user->name }}</td>
                        <td class="px-5 py-3.5 text-gray-500">{{ $user->employee->nik ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-gray-500">{{ $user->email }}</td>
                        <td class="px-5 py-3.5 text-gray-500">{{ $user->created_at->format('d M Y H:i') }}</td>

                        @if ($status !== 'pending')
                            <td class="px-5 py-3.5 text-gray-500">
                                {{ $user->approvedBy?->name ?? '-' }}
                                @if ($user->approved_at)
                                    <span class="block text-xs text-gray-400">{{ $user->approved_at->format('d M Y H:i') }}</span>
                                @endif
                            </td>
                        @endif

                        @if ($status === 'pending')
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-2">
                                    <form method="POST" action="{{ route('admin.user-approvals.approve', $user) }}"
                                          onsubmit="return confirm('Setujui akun {{ $user->name }}?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="min-h-11 rounded-lg border border-green-200 bg-green-50 px-3.5 text-green-700 font-medium transition hover:bg-green-100">
                                            Setujui
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.user-approvals.reject', $user) }}"
                                          onsubmit="return confirm('Tolak akun {{ $user->name }}?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="min-h-11 rounded-lg border border-red-200 bg-red-50 px-3.5 text-red-700 font-medium transition hover:bg-red-100">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-gray-400">
                            Tidak ada akun dengan status ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>

</x-app-layout>
