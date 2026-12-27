<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#102B22">
    <title>UNCP Room — @yield('title', 'Dashboard Dosen')</title>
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
      x-data="{ sidebarOpen: false, desktopSidebarOpen: true }">

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak
         x-transition.opacity.duration.200ms
         @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

    {{-- ═══════════ SIDEBAR DOSEN ═══════════ --}}
    <aside class="uncp-sidebar-dosen fixed top-0 left-0 z-40 h-full w-64 flex flex-col
                  transition-transform duration-300 ease-in-out"
                  :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full',
                          desktopSidebarOpen ? 'lg:translate-x-0' : 'lg:-translate-x-full']"
          x-cloak>

        {{-- Logo --}}
        <div class="flex items-center gap-3 px-6 h-16 border-b border-[rgba(255,255,255,0.08)] shrink-0">
            <img src="{{ asset('images/uncp-logo.png') }}" alt="UNCP Logo" class="w-9 h-9 object-contain rounded-xl">
            <div class="overflow-hidden">
                <p class="text-base font-bold text-white truncate">UNCP Room</p>
                <p class="text-[10px] text-white uppercase tracking-widest truncate">Portal Dosen</p>
            </div>
            <button @click="sidebarOpen = false" type="button"
                    aria-label="Tutup menu"
                    class="ml-auto lg:hidden p-1 rounded-md text-[#8FA898] hover:text-white hover:bg-white/10">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Nav links --}}
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-0.5">
            @php
                $dosenNavItems = [
                    ['label'=>'Dashboard','route'=>'dashboard','icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1h3a1 1 0 001-1V10"/>'],
                    ['label'=>'Persetujuan Ruangan','route'=>'dosen.room-approvals.index','icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>'],
                    ['label'=>'Jadwal Ruangan','route'=>'calendar.index','icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>'],
                    ['label'=>'Ajukan Reservasi','route'=>'reservations.create','icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v16m8-8H4"/>'],
                    ['label'=>'Reservasi Saya','route'=>'reservations.index','icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>'],
                ];
            @endphp
            @foreach ($dosenNavItems as $item)
                @php
                    $isActive = match ($item['route']) {
                        'dashboard' => request()->routeIs('dashboard'),
                        'dosen.room-approvals.index' => request()->routeIs('dosen.room-approvals.*'),
                        'calendar.index' => request()->routeIs('calendar.*'),
                        'reservations.create' => request()->routeIs('reservations.create'),
                        'reservations.index' => request()->routeIs('reservations.index', 'reservations.show', 'reservations.edit'),
                        default => request()->routeIs($item['route']),
                    };
                @endphp
                <a href="{{ route($item['route']) }}"
                   @if ($isActive) aria-current="page" @endif
                   class="uncp-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm {{ $isActive ? 'active' : '' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $item['icon'] !!}</svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Bottom actions --}}
        <div class="border-t border-[rgba(255,255,255,0.08)] px-3 py-3 shrink-0">
            <a href="{{ route('notifications.index') }}"
               class="uncp-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm mb-1 {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                Notifikasi
                @php $unreadDn = $sharedUnreadCount ?? 0; @endphp
                @if ($unreadDn > 0)
                <span class="ml-auto bg-[#087A43] text-white text-[10px] font-bold rounded-full w-5 h-5 flex items-center justify-center">{{ $unreadDn > 9 ? '9+' : $unreadDn }}</span>
                @endif
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-red-400 hover:text-red-300 hover:bg-[#087A43]/20 transition-colors duration-150">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- ═══════════ MAIN LAYOUT ═══════════ --}}
    <div class="min-h-screen flex flex-col"
         :class="desktopSidebarOpen ? 'lg:ml-64' : 'lg:ml-0'">

        {{-- TOP BAR DOSEN --}}
        <header class="uncp-header-dosen sticky top-0 z-20 h-16 flex items-center px-4 sm:px-6 gap-4">
            <button @click="sidebarOpen = true" type="button"
                    aria-label="Buka menu navigasi"
                    class="lg:hidden p-2 rounded-lg text-[#64756B] hover:text-[#102B22] hover:bg-[#E8F5ED] transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <button @click="desktopSidebarOpen = !desktopSidebarOpen" type="button"
                    :aria-expanded="desktopSidebarOpen" aria-label="Toggle sidebar"
                    class="hidden lg:flex p-2 rounded-lg text-[#64756B] hover:text-[#102B22] hover:bg-[#E8F5ED] transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16"/></svg>
            </button>

            <h1 class="text-sm font-semibold text-[#102B22] truncate">@yield('header-title', 'Dashboard Dosen')</h1>

            <div class="flex-1"></div>

            {{-- Notification bell --}}
            @php
                $udn = $sharedUnreadCount ?? 0;
                $urune = $sharedRecentUnread ?? collect();
            @endphp
            <div class="relative" x-data="{ dnNotifOpen: false }" @click.outside="dnNotifOpen = false">
                <button @click="dnNotifOpen = !dnNotifOpen" type="button"
                        aria-label="Notifikasi" :aria-expanded="dnNotifOpen"
                        class="relative p-2 rounded-lg text-[#64756B] hover:text-[#102B22] hover:bg-[#E8F5ED] transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if ($udn > 0)
                    <span class="absolute -top-0.5 -right-0.5 flex h-4 w-4">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-4 w-4 bg-red-500 text-white text-[9px] font-bold items-center justify-center">{{ $udn > 9 ? '9+' : $udn }}</span>
                    </span>
                    @endif
                </button>

                {{-- Dropdown --}}
                <div x-show="dnNotifOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-[-4px]"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-[#E0E9E2] rounded-xl shadow-lg shadow-black/5 py-1 z-50 overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-[#E0E9E2] flex items-center justify-between">
                        <span class="font-semibold text-sm text-[#102B22]">Notifikasi</span>
                        <a href="{{ route('notifications.index') }}" class="text-xs text-[#087A43] hover:text-[#066536]">Lihat Semua &rarr;</a>
                    </div>
                    @if ($urune->isEmpty())
                    <div class="px-4 py-6 text-center text-sm text-[#8FA898]">Tidak ada notifikasi baru</div>
                    @else
                    <div class="divide-y divide-[#E0E9E2] max-h-72 overflow-y-auto">
                        @foreach ($urune as $n)
                        <div class="p-3 hover:bg-[#F8FAF9] flex items-start gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-[#102B22] truncate">{{ $n->data['title'] ?? 'Pemberitahuan' }}</p>
                                <p class="text-xs text-[#64756B] mt-0.5 line-clamp-2">{{ $n->data['message'] ?? '-' }}</p>
                                <span class="text-[10px] text-[#8FA898] mt-1 block">{{ $n->created_at->diffForHumans() }}</span>
                            </div>
                            <form action="{{ route('notifications.markAsRead', $n->id) }}" method="POST">
                                @csrf
                                <button type="submit" aria-label="Tandai notifikasi ini dibaca" class="text-[#8FA898] hover:text-[#087A43] text-xs shrink-0">&check;</button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                    @if ($udn > 0)
                    <div class="p-2 border-t border-[#E0E9E2] bg-[#F8FAF9] text-center">
                        <form action="{{ route('notifications.markAllAsRead') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs text-[#087A43] hover:text-[#066536] font-medium">Tandai Semua Dibaca</button>
                        </form>
                    </div>
                    @endif
                    @endif
                </div>
            </div>

            {{-- User profile --}}
            <div class="flex items-center gap-3 pl-3 border-l border-[#E0E9E2]">
                <div class="hidden sm:block text-right">
                    <p class="text-sm font-semibold text-[#102B22] leading-tight">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-[#8FA898] leading-tight">Dosen</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#087A43] to-[#066536] flex items-center justify-center text-white text-sm font-bold shadow-md shadow-[#C9E6D5] shrink-0">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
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
            <div class="uncp-page-enter--dosen">
                @yield('content')
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
