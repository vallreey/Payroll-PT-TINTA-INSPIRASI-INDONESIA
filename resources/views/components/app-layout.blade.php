@props(['title' => 'Dashboard'])
@php
    $user = auth()->user();
    $userPhoto = $user->foto_profil
        ? asset('storage/'.ltrim($user->foto_profil, '/'))
        : $user->employee?->photo_url;

    $roleLabels = [
        'super_admin' => 'Super Admin',
        'hrd'         => 'HRD',
        'supervisor'  => 'Supervisor',
        'direktur'    => 'CEO/Direktur',
        'karyawan'    => 'Karyawan',
    ];

    $managers = ['super_admin', 'hrd', 'supervisor', 'direktur'];

    // 'route' = nama route. Menu yang route-nya belum dibuat tampil nonaktif,
    // lalu otomatis jadi link begitu route dengan nama tsb didaftarkan.
    $menu = [
        ['label' => 'Dashboard',          'icon' => 'dashboard',  'route' => 'dashboard',        'roles' => null],
        ['label' => 'Absensi',            'icon' => 'attendance', 'route' => 'attendance.index', 'roles' => null],
        ['label' => 'Karyawan',           'icon' => 'employees',  'route' => 'employees.index',  'roles' => $managers],
        ['label' => 'Penggajian',         'icon' => 'payroll',    'route' => 'payroll.index',    'roles' => null],
        ['label' => 'Izin & Cuti',        'icon' => 'leave',      'route' => 'leaves.index',     'roles' => null],
        ['label' => 'Tracking Lokasi',    'icon' => 'tracking',   'route' => 'tracking.index',   'roles' => null],
        ['label' => 'Manajemen Pengguna', 'icon' => 'users',      'route' => 'users.index',      'roles' => ['super_admin']],
        ['label' => 'Settings', 'icon' => 'settings',      'route' => 'settings.index',      'roles' => ['super_admin']],
    ];

    $menu = array_filter($menu, fn ($m) => $m['roles'] === null || in_array($user->role, $m['roles'], true));
    $hasRoute = fn (string $name) => \Illuminate\Support\Facades\Route::has($name);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - PT. Tinta Inspirasi Indonesia</title>
    @stack('styles')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f5f6fb] font-sans text-gray-900 antialiased"
      x-data="{ open: window.matchMedia('(min-width: 1024px)').matches }"
      @keydown.escape.window="if (window.innerWidth < 1024) open = false">

    {{-- Overlay (hanya mobile) --}}
    <div x-cloak x-show="open" x-transition.opacity
         class="fixed inset-0 z-30 bg-gray-900/40 lg:hidden"
         @click="open = false" aria-hidden="true"></div>

    {{-- ================= SIDEBAR ================= --}}
    <aside id="sidebar"
           class="mobile-safe-sidebar fixed inset-y-0 left-0 z-40 flex w-[230px] -translate-x-full flex-col bg-white shadow-card transition-transform duration-200 lg:translate-x-0"
           :class="{ 'translate-x-0!': open, '-translate-x-full!': !open }"
           aria-label="Menu utama">

        <div class="flex justify-center px-6 pb-8 pt-10">
            <img src="{{ asset('images/logoPT.png') }}" alt="PT. Tinta Inspirasi Indonesia" class="size-28 object-contain">
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto pb-4">
            @foreach ($menu as $item)
                @php
                    $ready  = $hasRoute($item['route']);
                    $active = $ready && (
                        request()->routeIs($item['route']) ||
                        ($item['route'] === 'settings.index' && request()->routeIs('settings.*'))
                    );
                @endphp

                @if ($ready)
                    <a href="{{ route($item['route']) }}"
                       @if ($active) aria-current="page" @endif
                       class="relative flex items-center gap-3.5 whitespace-nowrap py-3.5 pl-7 pr-3 text-sm focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-500 {{ $active ? 'bg-blue-50 font-medium text-blue-600' : 'text-gray-800 hover:bg-gray-50' }}">
                        @if ($active)
                            <span class="absolute inset-y-0 left-0 w-1.5 rounded-r-full bg-blue-600" aria-hidden="true"></span>
                        @endif
                        <x-icon :name="$item['icon']" />
                        {{ $item['label'] }}
                    </a>
                @else
                    <span aria-disabled="true" title="Halaman belum tersedia"
                          class="flex cursor-default items-center gap-3.5 whitespace-nowrap py-3.5 pl-7 pr-3 text-sm text-gray-800">
                        <x-icon :name="$item['icon']" />
                        {{ $item['label'] }}
                    </span>
                @endif
            @endforeach
        </nav>
    </aside>

    {{-- ================= KONTEN ================= --}}
    <div class="transition-[padding] duration-200 lg:pl-[230px]" :class="{ 'lg:pl-0!': !open }">
        <header class="mobile-safe-header sticky top-0 z-20 mx-auto flex w-full max-w-[1600px] items-start justify-between gap-4 border-b border-gray-200 bg-white/95 px-4 pb-3 pt-4 backdrop-blur-sm sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-start gap-4">
                <button type="button" @click="open = !open"
                        :aria-expanded="open.toString()" :aria-label="open ? 'Sembunyikan menu' : 'Tampilkan menu'" aria-controls="sidebar"
                        class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-white text-blue-600 shadow-card focus-visible:outline-2 focus-visible:outline-blue-500">
                    <x-icon name="menu" />
                </button>
                <div class="min-w-0 flex-1 pt-1">{{ $heading ?? '' }}</div>
            </div>

            <div class="flex shrink-0 items-center gap-3">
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
                            class="relative flex size-11 items-center justify-center rounded-full border border-blue-400 bg-white text-gray-800 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-500">
                        <x-icon name="bell" />
                        @if ($notificationUnreadCount > 0)
                            <span class="absolute -right-1 -top-1 flex min-h-5 min-w-5 items-center justify-center rounded-full bg-blue-600 px-1 text-[10px] font-semibold text-white" aria-hidden="true">
                                {{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}
                            </span>
                        @endif
                    </button>

                    <section id="header-notifications-dropdown" x-cloak x-show="open" x-transition
                             class="fixed right-4 top-16 z-50 w-[calc(100vw-3rem)] overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-gray-200 sm:absolute sm:right-0 sm:top-full sm:mt-2 sm:w-96"
                             aria-label="Notifikasi terbaru">
                        <header class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                            <div>
                                <h2 class="text-sm font-semibold text-gray-900">Notifikasi</h2>
                                <p class="mt-0.5 text-[11px] text-gray-500">Pembaruan aktivitas akun Anda</p>
                            </div>
                            @if ($notificationUnreadCount > 0)
                                <span class="rounded-full bg-blue-50 px-2 py-1 text-[10px] font-medium text-blue-700">{{ $notificationUnreadCount }} belum dibaca</span>
                            @endif
                        </header>

                        <div class="max-h-[min(65vh,28rem)] overflow-y-auto p-2">
                            <p x-show="loading && items.length === 0" class="px-3 py-8 text-center text-xs text-gray-500">Memuat notifikasi…</p>
                            <p x-show="loaded && items.length === 0 && !loading" class="px-3 py-8 text-center text-xs text-gray-500">Belum ada notifikasi.</p>
                            <ul class="space-y-1">
                                <template x-for="notification in items" :key="notification.id">
                                    <li>
                                        <a :href="notification.url" @click="open = false"
                                           :class="notification.read ? 'bg-white hover:bg-gray-50' : 'bg-blue-50/60 hover:bg-blue-50'"
                                           class="block rounded-lg px-3 py-3 focus-visible:outline-2 focus-visible:outline-blue-500">
                                            <span class="flex items-start gap-2">
                                                <span :class="notification.read ? 'bg-gray-200' : 'bg-blue-500'" class="mt-1.5 size-2 shrink-0 rounded-full" aria-hidden="true"></span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex items-start justify-between gap-2">
                                                        <span x-text="notification.title" class="text-xs font-semibold text-gray-900"></span>
                                                        <span x-text="notification.typeLabel" class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[9px] font-medium text-gray-600"></span>
                                                    </span>
                                                    <span x-text="notification.message" class="mt-1 block break-words text-[11px] leading-relaxed text-gray-600"></span>
                                                    <span x-text="notification.createdAt" class="mt-1.5 block text-[10px] text-gray-400"></span>
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="error" x-text="error" role="alert" class="px-3 py-2 text-center text-[11px] text-red-600"></p>
                        </div>

                        <footer class="border-t border-gray-100 p-2">
                            <button type="button" x-show="hasMore" @click="loadMore()" :disabled="loading"
                                    class="min-h-10 w-full rounded-lg px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50 disabled:cursor-wait disabled:text-gray-400">
                                <span x-text="loading ? 'Memuat…' : 'Tampilkan lebih banyak'"></span>
                            </button>
                            <p x-show="loaded && !hasMore && items.length > 0" class="py-2 text-center text-[10px] text-gray-400">Semua notifikasi telah ditampilkan.</p>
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
                            <p class="truncate text-sm font-medium text-gray-900">{{ $user->nama_tampil }}</p>
                            <p class="text-xs text-gray-500">{{ $roleLabels[$user->role] ?? $user->role }}</p>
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
                            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <x-icon name="logout" size="size-4" /> Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[1600px] px-4 pb-24 pt-5 sm:px-6 sm:pt-6 lg:px-8 lg:pb-8">
            {{ $slot }}
        </main>
    </div>

    <nav aria-label="Navigasi cepat" class="mobile-bottom-nav fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-gray-200 bg-white/95 px-2 pt-2 shadow-[0_-4px_16px_rgb(15_23_42_/_0.06)] backdrop-blur lg:hidden">
        @foreach ([
            ['label' => 'Beranda', 'icon' => 'dashboard', 'route' => 'dashboard'],
            ['label' => 'Absensi', 'icon' => 'attendance', 'route' => 'attendance.index'],
            ['label' => 'Gaji', 'icon' => 'payroll', 'route' => 'payroll.index'],
            ['label' => 'Izin/Cuti', 'icon' => 'leave', 'route' => 'leaves.index'],
        ] as $item)
            @php
                $active = request()->routeIs($item['route']);
            @endphp
            <a href="{{ route($item['route']) }}"
               @if ($active) aria-current="page" @endif
               @click="if (window.innerWidth < 1024) open = false"
               class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl text-[10px] font-medium {{ $active ? 'bg-blue-50 text-blue-700' : 'text-gray-500 hover:bg-gray-50' }}">
                <x-icon :name="$item['icon']" size="size-5" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" @click="open = true" aria-controls="sidebar" :aria-expanded="open.toString()"
                class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl text-[10px] font-medium text-gray-500 hover:bg-gray-50">
            <x-icon name="menu" size="size-5" />
            <span>Menu</span>
        </button>
    </nav>
    @stack('scripts')
</body>
</html>
