@props(['title' => 'Dashboard'])
@php
    $user = auth()->user();
    $userPhoto = $user->foto_profil
        ? route('profile.photo')
        : $user->employee?->photo_url;

    // 'route' = nama route. Menu yang route-nya belum dibuat tampil nonaktif,
    // lalu otomatis jadi link begitu route dengan nama tsb didaftarkan.
    $menu = [
        ['label' => 'Dashboard',          'icon' => 'dashboard',  'image' => 'DashboardIcon.png',         'route' => 'dashboard',        'roles' => null],
        ['label' => 'Absensi',            'icon' => 'attendance', 'image' => 'AbsensiIcon.png',            'route' => 'attendance.index', 'permission' => 'attendance.view'],
        ['label' => 'Karyawan',           'icon' => 'employees',  'image' => 'KaryawanIcon.png',           'route' => 'employees.index',  'permission' => 'employees.view'],
        ['label' => 'Penggajian',         'icon' => 'payroll',    'image' => 'PenggajianIcon.png',         'route' => 'payroll.index',    'permission' => 'payroll.view'],
        ['label' => 'Izin & Cuti',        'icon' => 'leave',      'image' => 'IzinCutiIcon.png',           'route' => 'leaves.index',     'permission' => 'leaves.view'],
        ['label' => 'Tracking Lokasi',    'icon' => 'tracking',   'image' => 'TrackingLokasiIcon.png',     'route' => 'tracking.index',   'permission' => 'tracking.view'],
        ['label' => 'Pengumuman',         'icon' => 'documents',  'image' => 'DashboardIcon.png',         'route' => 'announcements.index', 'roles' => null],
        ['label' => 'Manajemen Pengguna', 'icon' => 'users',      'image' => 'ManajemenPenggunaIcon.png', 'route' => 'users.index',      'roles' => ['super_admin']],
        ['label' => 'Pengaturan',         'icon' => 'settings',   'image' => 'SettingsIcon.png',           'route' => 'settings.index',   'roles' => null],
    ];

    $menu = array_filter($menu, fn ($m) => isset($m['permission'])
        ? $user->hasPermission($m['permission'])
        : ($m['roles'] === null || in_array($user->role, $m['roles'], true)));
    $hasRoute = fn (string $name) => \Illuminate\Support\Facades\Route::has($name);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1D4ED8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Payroll Tinta">
    <title>{{ $title }} - PT. Tinta Inspirasi Indonesia</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logoPT.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/app-icon-192.png') }}">
    @stack('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Mono:wght@400;500&family=Red+Hat+Text:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[#F4F7FE] font-sans text-[#1A1B23] antialiased"
      x-data="{ open: window.matchMedia('(min-width: 1024px)').matches, isDesktop: window.matchMedia('(min-width: 1024px)').matches }"
      @resize.window="isDesktop = window.matchMedia('(min-width: 1024px)').matches; if (isDesktop) open = true"
      @keydown.escape.window="if (!isDesktop) open = false">

    {{-- Overlay (hanya mobile) --}}
    <div x-cloak x-show="open && !isDesktop" x-transition.opacity
         class="fixed inset-0 z-40 bg-[#2E3039]/50 lg:hidden"
         @click="open = false" aria-hidden="true"></div>

    {{-- ================= SIDEBAR / DRAWER ================= --}}
    <aside id="sidebar"
           :role="!isDesktop && open ? 'dialog' : null"
           :aria-modal="!isDesktop && open ? 'true' : null"
           class="mobile-safe-sidebar fixed inset-y-0 left-0 z-50 flex w-72 max-w-full -translate-x-full flex-col border-r border-[#E2E8F0] bg-white shadow-xl transition-transform duration-200 lg:z-40 lg:w-[240px] lg:translate-x-0 lg:shadow-none"
           :class="{ 'translate-x-0!': open, '-translate-x-full!': !open }"
           aria-label="Menu navigasi">

        {{-- Header drawer mobile --}}
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3.5 lg:hidden">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-full border border-[#E2E8F0] p-1">
                    <img src="{{ asset('images/logoPT.png') }}" alt="PT. Tinta Inspirasi Indonesia" class="size-7 object-contain">
                </div>
                <span class="font-display truncate text-sm font-semibold text-[#1A1B23]">PT. Tinta Inspirasi</span>
            </div>
            <button type="button" @click="open = false" aria-label="Tutup menu"
                    class="inline-flex size-9 shrink-0 items-center justify-center rounded border border-[#E2E8F0] text-[#64748B] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                <x-icon name="x" size="size-4" />
            </button>
        </div>

        {{-- Logo desktop --}}
        <div class="hidden justify-center px-6 pb-6 pt-8 lg:flex">
            <img src="{{ asset('images/logoPT.png') }}" alt="PT. Tinta Inspirasi Indonesia" class="size-24 object-contain">
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto p-3 lg:px-3 lg:pb-4">
            @foreach ($menu as $item)
                @php
                    $ready  = $hasRoute($item['route']);
                    $active = $ready && (
                        request()->routeIs($item['route']) ||
                        ($item['route'] === 'users.index' && request()->routeIs('users.*')) ||
                        ($item['route'] === 'settings.index' && request()->routeIs('settings.*'))
                    );
                @endphp

                @if ($ready)
                    <a href="{{ route($item['route']) }}"
                       @if ($active) aria-current="page" @endif
                       @click="if (!isDesktop) open = false"
                       class="relative flex items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2.5 text-sm transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#1D4ED8] {{ $active ? 'bg-[#EFF6FF] font-semibold text-[#1D4ED8]' : 'font-medium text-[#434655] hover:bg-slate-50 hover:text-[#1A1B23]' }}">
                        <img src="{{ asset('images/'.$item['image']) }}" alt="" class="size-5 object-contain">
                        <span>{{ $item['label'] }}</span>
                    </a>
                @else
                    <span aria-disabled="true" title="Halaman belum tersedia"
                          class="flex cursor-default items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2.5 text-sm font-medium text-[#64748B]">
                        <img src="{{ asset('images/'.$item['image']) }}" alt="" class="size-5 object-contain opacity-60">
                        <span>{{ $item['label'] }}</span>
                    </span>
                @endif
            @endforeach
        </nav>
    </aside>

    {{-- ================= KONTEN ================= --}}
    <div class="flex min-h-dvh flex-col transition-[padding] duration-200 lg:pl-[240px]" :class="{ 'lg:pl-0!': !open }">
        <header class="mobile-safe-header sticky top-0 z-30 mx-auto flex w-full max-w-[1600px] items-center justify-between gap-2 border-b border-[#E2E8F0] bg-white px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="open = !open"
                        :aria-expanded="open.toString()" :aria-label="open ? 'Sembunyikan menu' : 'Buka menu navigasi'" aria-controls="sidebar"
                        class="inline-flex size-10 shrink-0 items-center justify-center rounded border border-[#E2E8F0] bg-white text-[#1D4ED8] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                    <x-icon name="menu" size="size-5" />
                </button>
                <div class="min-w-0 flex-1">{{ $heading ?? '' }}</div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                {{-- Slot opsional untuk kontrol khusus halaman (mis. rentang tanggal) --}}
                {{ $actions ?? '' }}

                <div class="relative" x-data="{ open: false, items: [], loaded: false, loading: false, hasMore: true, error: '', endpoint: {{ Illuminate\Support\Js::from(route('notifications.index')) }}, async loadMore() {
                    if (this.loading || !this.hasMore) return
                    this.loading = true
                    this.error = ''
                    const endpoint = new URL(this.endpoint, window.location.origin)
                    const cursor = this.items.at(-1)?.id
                    if (cursor) endpoint.searchParams.set('before', cursor)
                    try {
                        const response = await fetch(endpoint, { headers: { Accept: 'application/json' } })
                        const result = await response.json()
                        if (!response.ok) throw new Error(result.message || 'Permintaan notifikasi gagal.')
                        this.items.push(...result.items)
                        this.hasMore = result.hasMore
                        this.loaded = true
                    } catch (requestError) {
                        this.error = 'Notifikasi tidak dapat dimuat. Silakan coba lagi.'
                        console.error(requestError)
                    } finally {
                        this.loading = false
                    }
                } }" @click.outside="open = false" @keydown.escape.stop="open = false">
                    <button type="button" @click="open = !open; if (open && !loaded) loadMore()"
                            :aria-expanded="open.toString()" aria-haspopup="true" aria-controls="header-notifications-dropdown"
                            aria-label="Notifikasi{{ $notificationUnreadCount > 0 ? ', '.$notificationUnreadCount.' belum dibaca' : '' }}"
                            class="relative inline-flex size-10 items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-[#64748B] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                        <x-icon name="bell" size="size-5" />
                        @if ($notificationUnreadCount > 0)
                            <span class="absolute -right-1 -top-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#1D4ED8] px-1 text-[11px] font-semibold tabular-nums text-white" aria-hidden="true">
                                {{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}
                            </span>
                        @endif
                    </button>

                    <section id="header-notifications-dropdown" x-cloak x-show="open" x-transition
                             class="fixed right-4 top-16 z-50 w-[calc(100vw-2rem)] overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-[#E2E8F0] sm:absolute sm:right-0 sm:top-full sm:mt-2 sm:w-96"
                             aria-label="Notifikasi terbaru">
                        <header class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3">
                            <div>
                                <h2 class="font-display text-sm font-semibold text-[#1A1B23]">Notifikasi</h2>
                                <p class="mt-0.5 text-[11px] text-[#64748B]">Pembaruan aktivitas akun Anda</p>
                            </div>
                            @if ($notificationUnreadCount > 0)
                                <span class="rounded-full bg-[#EFF6FF] px-2 py-1 text-[10px] font-medium text-[#1D4ED8]">{{ $notificationUnreadCount }} belum dibaca</span>
                            @endif
                        </header>

                        <div class="max-h-[min(65vh,28rem)] overflow-y-auto p-2">
                            <p x-show="loading && items.length === 0" class="px-3 py-8 text-center text-xs text-[#64748B]">Memuat notifikasi…</p>
                            <p x-show="loaded && items.length === 0 && !loading" class="px-3 py-8 text-center text-xs text-[#64748B]">Belum ada notifikasi.</p>
                            <ul class="space-y-1">
                                <template x-for="notification in items" :key="notification.id">
                                    <li>
                                        <a :href="notification.url" @click="open = false"
                                           :class="notification.read ? 'bg-white hover:bg-slate-50' : 'bg-[#EFF6FF]/60 hover:bg-[#EFF6FF]'"
                                           class="block rounded-lg px-3 py-3 focus-visible:outline-2 focus-visible:outline-[#1D4ED8]">
                                            <span class="flex items-start gap-2">
                                                <span :class="notification.read ? 'bg-slate-200' : 'bg-[#2563EB]'" class="mt-1.5 size-2 shrink-0 rounded-full" aria-hidden="true"></span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex items-start justify-between gap-2">
                                                        <span x-text="notification.title" class="text-xs font-semibold text-[#1A1B23]"></span>
                                                        <span x-text="notification.typeLabel" class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-medium text-[#64748B]"></span>
                                                    </span>
                                                    <span x-text="notification.message" class="mt-1 block break-words text-[11px] leading-relaxed text-[#434655]"></span>
                                                    <span x-text="notification.createdAt" class="mt-1.5 block text-[10px] text-[#64748B]"></span>
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="error" x-text="error" role="alert" class="px-3 py-2 text-center text-[11px] text-[#93000A]"></p>
                        </div>

                        <footer class="border-t border-[#E2E8F0] p-2">
                            <button type="button" x-show="hasMore" @click="loadMore()" :disabled="loading"
                                    class="min-h-10 w-full rounded-lg px-3 py-2 text-xs font-semibold text-[#1D4ED8] hover:bg-[#EFF6FF] disabled:cursor-wait disabled:text-[#64748B]">
                                <span x-text="loading ? 'Memuat…' : 'Tampilkan lebih banyak'"></span>
                            </button>
                            <p x-show="loaded && !hasMore && items.length > 0" class="py-2 text-center text-[10px] text-[#64748B]">Semua notifikasi telah ditampilkan.</p>
                        </footer>
                    </section>
                </div>

                {{-- Avatar + menu akun --}}
                <div class="relative" x-data="{ menu: false, accessibilityOpen: false, activeCategory: null }"
                     @keydown.escape="menu = false; accessibilityOpen = false; activeCategory = null"
                     @click.outside="menu = false; accessibilityOpen = false; activeCategory = null">
                    <button type="button" @click="menu = !menu; if (!menu) { accessibilityOpen = false; activeCategory = null }"
                            :aria-expanded="menu.toString()" aria-haspopup="true" aria-controls="profile-menu" aria-label="Menu akun"
                            class="block rounded-full border border-blue-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500">
                        <x-avatar :name="$user->nama_tampil" :photo="$userPhoto" size="size-11" />
                    </button>
                    <div id="profile-menu" x-cloak x-show="menu" x-transition
                         class="absolute right-0 z-50 mt-2 max-h-[min(80vh,36rem)] w-64 max-w-[calc(100vw-2rem)] overflow-y-auto rounded-xl bg-white p-2 shadow-xl ring-1 ring-gray-200">
                        <div class="px-3 py-2">
                            <p class="truncate text-sm font-semibold text-[#1A1B23]">{{ $user->nama_tampil }}</p>
                            <p class="text-xs text-[#64748B]">{{ $user->role_label }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}"
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                            <x-icon name="users" size="size-4" />
                            Profil Saya
                        </a>
                        <a href="{{ route('settings.security') }}"
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                            <x-icon name="settings" size="size-4" />
                            Keamanan Akun
                        </a>
                        <div class="mt-1 border-t border-gray-100 pt-1">
                            <button type="button" @click="accessibilityOpen = !accessibilityOpen; activeCategory = null"
                                    :aria-expanded="accessibilityOpen.toString()" aria-controls="profile-accessibility-menu"
                                    class="flex min-h-10 w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-blue-500">
                                <x-icon name="eye" size="size-4" />
                                <span class="flex-1">Aksesibilitas</span>
                                <x-icon name="chevron-right" size="size-4" class="transition-transform" ::class="{ 'rotate-90': accessibilityOpen }" />
                            </button>

                            <div id="profile-accessibility-menu" x-cloak x-show="accessibilityOpen" x-transition
                                 class="mt-1 space-y-1 rounded-lg bg-gray-50 p-2">
                                <div>
                                    <button type="button" @click="activeCategory = activeCategory === 'color' ? null : 'color'"
                                            :aria-expanded="(activeCategory === 'color').toString()" aria-controls="accessibility-color-options"
                                            class="flex min-h-10 w-full items-center gap-2 rounded-md px-2 text-left text-xs font-medium text-gray-700 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">
                                        <x-icon name="eye" size="size-4" />
                                        <span class="flex-1">Buta Warna</span>
                                        <x-icon name="chevron-right" size="size-4" class="transition-transform" ::class="{ 'rotate-90': activeCategory === 'color' }" />
                                    </button>
                                    <div id="accessibility-color-options" x-cloak x-show="activeCategory === 'color'" x-transition class="space-y-0.5 pb-1 pl-8">
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Protanopia</button>
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Deuteranopia</button>
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Tritanopia</button>
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Normal / Reset</button>
                                    </div>
                                </div>

                                <div>
                                    <button type="button" @click="activeCategory = activeCategory === 'vision' ? null : 'vision'"
                                            :aria-expanded="(activeCategory === 'vision').toString()" aria-controls="accessibility-vision-options"
                                            class="flex min-h-10 w-full items-center gap-2 rounded-md px-2 text-left text-xs font-medium text-gray-700 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">
                                        <x-icon name="eye" size="size-4" />
                                        <span class="flex-1">Tunanetra</span>
                                        <x-icon name="chevron-right" size="size-4" class="transition-transform" ::class="{ 'rotate-90': activeCategory === 'vision' }" />
                                    </button>
                                    <div id="accessibility-vision-options" x-cloak x-show="activeCategory === 'vision'" x-transition class="space-y-0.5 pb-1 pl-8">
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Kontras Tinggi</button>
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Perbesar Tampilan</button>
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Bantuan Pembaca Layar</button>
                                    </div>
                                </div>

                                <div>
                                    <button type="button" @click="activeCategory = activeCategory === 'reading' ? null : 'reading'"
                                            :aria-expanded="(activeCategory === 'reading').toString()" aria-controls="accessibility-reading-options"
                                            class="flex min-h-10 w-full items-center gap-2 rounded-md px-2 text-left text-xs font-medium text-gray-700 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">
                                        <x-icon name="settings" size="size-4" />
                                        <span class="flex-1">Kesulitan Membaca</span>
                                        <x-icon name="chevron-right" size="size-4" class="transition-transform" ::class="{ 'rotate-90': activeCategory === 'reading' }" />
                                    </button>
                                    <div id="accessibility-reading-options" x-cloak x-show="activeCategory === 'reading'" x-transition class="space-y-0.5 pb-1 pl-8">
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Font Mudah Dibaca</button>
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Jarak Antar Teks</button>
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Garis Bawah Tautan</button>
                                    </div>
                                </div>

                                <div>
                                    <button type="button" @click="activeCategory = activeCategory === 'motor' ? null : 'motor'"
                                            :aria-expanded="(activeCategory === 'motor').toString()" aria-controls="accessibility-motor-options"
                                            class="flex min-h-10 w-full items-center gap-2 rounded-md px-2 text-left text-xs font-medium text-gray-700 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">
                                        <x-icon name="users" size="size-4" />
                                        <span class="flex-1">Keterbatasan Motorik</span>
                                        <x-icon name="chevron-right" size="size-4" class="transition-transform" ::class="{ 'rotate-90': activeCategory === 'motor' }" />
                                    </button>
                                    <div id="accessibility-motor-options" x-cloak x-show="activeCategory === 'motor'" x-transition class="space-y-0.5 pb-1 pl-8">
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Navigasi Keyboard</button>
                                        <button type="button" class="accessibility-option min-h-9 w-full rounded-md px-2 text-left text-xs text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">Kurangi Animasi</button>
                                    </div>
                                </div>

                                <div class="border-t border-gray-200 pt-1">
                                    <button type="button" class="accessibility-reset flex min-h-9 w-full items-center gap-2 rounded-md px-2 text-left text-xs font-medium text-gray-600 hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-500">
                                        <x-icon name="rotate-ccw" size="size-4" />
                                        Reset Semua Pengaturan
                                    </button>
                                </div>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100 pt-1">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-[#434655] hover:bg-slate-50">
                                <x-icon name="logout" size="size-4" /> Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[1600px] flex-1 px-4 pb-24 pt-4 sm:px-6 sm:pt-6 lg:px-8 lg:pb-8">
            {{ $slot }}
        </main>
    </div>

    @php
        $quickMenu = array_filter([
                ['label' => 'Beranda', 'image' => 'DashboardIcon.png', 'route' => 'dashboard', 'permission' => null],
                ['label' => 'Absensi', 'image' => 'AbsensiIcon.png', 'route' => 'attendance.index', 'permission' => 'attendance.view'],
                ['label' => 'Gaji', 'image' => 'PenggajianIcon.png', 'route' => 'payroll.index', 'permission' => 'payroll.view'],
                ['label' => 'Izin/Cuti', 'image' => 'IzinCutiIcon.png', 'route' => 'leaves.index', 'permission' => 'leaves.view'],
        ], fn ($item) => $item['permission'] === null || $user->hasPermission($item['permission']));
    @endphp
    <nav aria-label="Navigasi cepat mobile" class="mobile-bottom-nav fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 gap-1 border-t border-[#E2E8F0] bg-white px-1.5 py-1.5 lg:hidden">
        @foreach ($quickMenu as $item)
            @php
                $active = request()->routeIs($item['route']);
            @endphp
            <a href="{{ route($item['route']) }}"
               @if ($active) aria-current="page" @endif
               @click="if (!isDesktop) open = false"
               class="flex min-h-11 flex-col items-center justify-center gap-0.5 rounded py-1 text-[11px] font-medium {{ $active ? 'bg-[#EFF6FF] font-semibold text-[#1D4ED8]' : 'text-[#64748B] hover:bg-slate-50' }}">
                <img src="{{ asset('images/'.$item['image']) }}" alt="" class="size-5 object-contain">
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" @click="open = true" aria-controls="sidebar" :aria-expanded="open.toString()"
                class="flex min-h-11 flex-col items-center justify-center gap-0.5 rounded py-1 text-[11px] font-medium text-[#64748B] hover:bg-slate-50">
            <img src="{{ asset('images/SettingsIcon.png') }}" alt="" class="size-5 object-contain">
            <span>Menu</span>
        </button>
    </nav>
    @stack('scripts')
</body>
</html>
