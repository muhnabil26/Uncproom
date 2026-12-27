<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#102B22">
    <title>UNCP Room — @yield('title', 'Dashboard')</title>
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    @include('partials.favicon')
    @vite(['resources/css/app.css', 'resources/css/dashboard.css'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
    @stack('styles')
    @include('partials.pwa-register')
</head>
<body class="bg-[#F5F8F5] min-h-screen font-sans antialiased text-[#102B22]"
      x-data="{ sidebarOpen: false }">

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak
         x-transition.opacity.duration.200ms
         @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

    {{-- ═══════════ SIDEBAR ═══════════ --}}
    <aside :class="[
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
                'lg:translate-x-0',
                'fixed top-0 left-0 z-40 h-full w-64 flex flex-col',
                'bg-[#102B22] border-r border-[rgba(255,255,255,0.08)] transition-transform duration-300 ease-in-out'
            ]"
          x-cloak>

        {{-- Logo --}}
        <div class="flex items-center gap-3 px-6 h-16 border-b border-[rgba(255,255,255,0.08)] shrink-0">
            <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-9 h-9 object-contain rounded-xl">
            <div class="overflow-hidden">
                <p class="text-base font-bold text-white truncate">UNCP Room</p>
                <p class="text-[10px] text-white uppercase tracking-widest truncate">SIRU UC Palopo</p>
            </div>
            <button @click="sidebarOpen = false" type="button"
                    aria-label="Tutup menu"
                    class="ml-auto lg:hidden p-1 rounded-md text-[#8FA898] hover:text-white hover:bg-[#1B4032]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-0.5">
            @php
                $roleSlug = auth()->user()?->role?->slug;
                $navItems = match($roleSlug) {
                    'admin' => [
                        ['label'=>'Dashboard','route'=>'dashboard',                          'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>'],
                        ['label'=>'Gedung','route'=>'buildings.index',                       'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>'],
                        ['label'=>'Ruangan','route'=>'rooms.index',                         'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>'],
                        ['label'=>'Fasilitas','route'=>'facilities.index',                  'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>'],
                        ['label'=>'Jadwal','route'=>'schedules.index',                      'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>'],
                        ['label'=>'Reservasi','route'=>'reservations.index',                'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>'],
                        ['label'=>'Kalender','route'=>'calendar.index',                     'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>'],
                        ['label'=>'Laporan','route'=>'reports.index',                       'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>'],
                    ],
                    'dosen' => [
                        ['label'=>'Dashboard','route'=>'dashboard',                         'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>'],
                        ['label'=>'Ajukan Reservasi','route'=>'reservations.create',        'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v16m8-8H4"/>'],
                        ['label'=>'Reservasi Saya','route'=>'reservations.index',           'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>'],
                        ['label'=>'Persetujuan Ruangan','route'=>'dosen.room-approvals.index', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>'],
                        ['label'=>'Kalender','route'=>'calendar.index',                     'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>'],
                    ],
                    'mahasiswa' => [
                        ['label'=>'Dashboard','route'=>'dashboard',                         'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>'],
                        ['label'=>'Ajukan Reservasi','route'=>'reservations.create',        'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v16m8-8H4"/>'],
                        ['label'=>'Reservasi Saya','route'=>'reservations.index',           'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>'],
                        ['label'=>'Kalender','route'=>'calendar.index',                     'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>'],
                    ],
                    default => [['label'=>'Dashboard','route'=>'dashboard','icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>']]
                };
                $isGlobalAdmin = auth()->user()?->isGlobalAdmin() ?? false;
                if ($isGlobalAdmin && $roleSlug === 'admin') {
                    $navItems[] = ['label'=>'Verifikasi Mahasiswa','route'=>'admin.student-verifications.index','icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>'];
                }
                if (! $isGlobalAdmin) {
                    $globalOnlyRoutes = ['maintenance-categories.index', 'admin.master-mahasiswa.index', 'admin.student-verifications.index'];
                    $navItems = array_values(array_filter($navItems, fn ($item) => ! in_array($item['route'], $globalOnlyRoutes, true)));
                }
            @endphp

            @foreach ($navItems as $item)
                @php
                    $isActive = request()->routeIs($item['route']) || (str_starts_with($item['route'], 'reservations.') && request()->routeIs('reservations.*'))
                              || (str_starts_with($item['route'], 'buildings.') && request()->routeIs('buildings.*'))
                              || (str_starts_with($item['route'], 'rooms.') && request()->routeIs('rooms.*'))
                              || (str_starts_with($item['route'], 'schedules.') && request()->routeIs('schedules.*'))
                              || (str_starts_with($item['route'], 'facilities.') && request()->routeIs('facilities.*'))
                              || (str_starts_with($item['route'], 'notifications.') && request()->routeIs('notifications.*'))
                              || (str_starts_with($item['route'], 'reports.') && request()->routeIs('reports.*'))
                              || (str_starts_with($item['route'], 'calendar.') && request()->routeIs('calendar.*'))
                              || (str_starts_with($item['route'], 'dosen.') && request()->routeIs('dosen.*'));
                @endphp
                <a href="{{ route($item['route']) }}"
                   class="uncp-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm {{ $isActive ? 'active' : 'text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $item['icon'] !!}</svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Bottom actions --}}
        <div class="border-t border-[rgba(255,255,255,0.08)] px-3 py-3 shrink-0 hidden lg:block">
            <a href="{{ route('notifications.index') }}"
               class="uncp-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-white mb-1 {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                Notifikasi
                @php $unc = $sharedUnreadCount ?? 0; @endphp
                @if ($unc > 0)
                <span class="ml-auto bg-[#087A43] text-white text-[10px] font-bold rounded-full w-5 h-5 flex items-center justify-center">{{ $unc > 9 ? '9+' : $unc }}</span>
                @endif
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-red-400 hover:text-red-300 hover:bg-[#1B4032] transition-colors duration-150">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- ═══════════ MAIN LAYOUT ═══════════ --}}
    <div class="lg:ml-64 min-h-screen flex flex-col">

        {{-- TOP BAR --}}
        <header class="sticky top-0 z-20 bg-[#FFFFFF]/90 backdrop-blur-md border-b border-[#E0E9E2] h-16 flex items-center px-4 sm:px-6 gap-4">
            <button @click="sidebarOpen = true" type="button"
                    aria-label="Buka menu navigasi"
                    class="lg:hidden p-2 rounded-lg text-[#64756B] hover:text-[#102B22] hover:bg-[#F5F8F5] transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <h1 class="lg:hidden text-sm font-semibold text-[#102B22] truncate">@yield('header-title', 'UNCP Room')</h1>

            <div class="flex-1"></div>

            {{-- Notification bell --}}
            @php
                $uc  = $sharedUnreadCount ?? 0;
                $run = $sharedRecentUnread ?? collect();
            @endphp
            <div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
                <button @click="notifOpen = !notifOpen" type="button"
                        aria-label="Notifikasi" :aria-expanded="notifOpen"
                        class="relative p-2 rounded-lg text-[#8FA898] hover:text-[#102B22] hover:bg-[#E8F5ED] transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if ($uc > 0)
                    <span class="absolute -top-0.5 -right-0.5 flex h-4 w-4">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-4 w-4 bg-red-500 text-white text-[9px] font-bold items-center justify-center">{{ $uc > 9 ? '9+' : $uc }}</span>
                    </span>
                    @endif
                </button>

                {{-- Dropdown --}}
                <div x-show="notifOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-[-4px]"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-[#E0E9E2] rounded-xl shadow-lg shadow-black/5 py-1 z-50 overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-[rgba(226,232,240,0.85)] flex items-center justify-between">
                        <span class="font-semibold text-sm text-[#102B22]">Notifikasi</span>
                        <a href="{{ route('notifications.index') }}" class="text-xs text-[#066536] hover:text-[#087A43]">Lihat Semua &rarr;</a>
                    </div>
                    @if ($run->isEmpty())
                    <div class="px-4 py-6 text-center text-sm text-[#8FA898]">Tidak ada notifikasi baru</div>
                    @else
                    <div class="divide-y divide-[rgba(226,232,240,0.7)] max-h-72 overflow-y-auto">
                        @foreach ($run as $n)
                        <div class="p-3 hover:bg-[#FFFFFF] flex items-start gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-[#102B22] truncate">{{ $n->data['title'] ?? 'Pemberitahuan' }}</p>
                                <p class="text-xs text-[#8FA898] mt-0.5 line-clamp-2">{{ $n->data['message'] ?? '-' }}</p>
                                <span class="text-[10px] text-[#8FA898] mt-1 block">{{ $n->created_at->diffForHumans() }}</span>
                            </div>
                            <form action="{{ route('notifications.markAsRead', $n->id) }}" method="POST">
                                @csrf
                                <button type="submit" aria-label="Tandai notifikasi ini dibaca" class="text-[#8FA898] hover:text-[#16A34A] text-xs shrink-0">&check;</button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                    @if ($uc > 0)
                    <div class="p-2 border-t border-[rgba(226,232,240,0.85)] bg-[#FFFFFF] text-center">
                        <form action="{{ route('notifications.markAllAsRead') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs text-[#066536] hover:text-[#087A43] font-medium">Tandai Semua Dibaca</button>
                        </form>
                    </div>
                    @endif
                    @endif
                </div>
            </div>

            {{-- User menu --}}
            <div class="flex items-center gap-3 pl-3 border-l border-[#E0E9E2]">
                <div class="hidden sm:block text-right">
                    <p class="text-sm font-semibold text-[#102B22] leading-tight">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-[#8FA898] leading-tight">{{ auth()->user()->role?->name ?? 'User' }}</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#087A43] to-[#066536] flex items-center justify-center text-white text-sm font-bold shadow-md shadow-[#087A43]/20 shrink-0">
                    {{ substr(auth()->user()->name, 0, 1) }}
                </div>
            </div>
        </header>

        {{-- CONTENT --}}
        <main class="flex-1 py-6 px-4 sm:px-6">
            @if (session('success'))
            <div class="mb-4 border border-green-200 rounded-xl px-4 py-3 text-sm text-green-800 flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('success') }}
                </span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="text-green-600 hover:text-green-800 ml-4">&times;</button>
            </div>
            @endif
            @if ($errors->any())
            <div class="mb-4 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
            <div class="uncp-page-enter">
                @yield('content')
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
