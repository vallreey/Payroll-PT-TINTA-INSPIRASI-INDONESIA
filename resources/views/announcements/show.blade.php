<x-app-layout :title="$visibleAnnouncement->judul">
    <x-slot:heading>
        <h1 class="font-display truncate text-xl font-semibold text-[#1A1B23] sm:text-2xl">Pengumuman</h1>
        <p class="mt-0.5 text-xs text-[#64748B]">Informasi perusahaan</p>
    </x-slot:heading>

    <article class="rounded-lg border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-6">
        <a href="{{ route('announcements.index') }}" class="text-sm font-semibold text-[#1D4ED8] hover:underline">&larr; Kembali ke pengumuman</a>
        <h2 class="mt-4 font-display text-xl font-semibold text-[#1A1B23] sm:text-2xl">{{ $visibleAnnouncement->judul }}</h2>
        <p class="mt-2 text-xs text-[#64748B]">
            {{ $visibleAnnouncement->audienceLabel() }}
            <span aria-hidden="true">·</span>
            {{ $visibleAnnouncement->created_at->locale('id')->translatedFormat('j F Y, H.i') }}
            <span aria-hidden="true">·</span>
            {{ $visibleAnnouncement->creator?->employee?->nama_lengkap ?? $visibleAnnouncement->creator?->username ?? 'Admin' }}
        </p>
        <div class="mt-6 whitespace-pre-line break-words text-sm leading-7 text-[#334155]">{{ $visibleAnnouncement->isi }}</div>
    </article>
</x-app-layout>
