@extends('layouts.dashboard-dosen')

@section('title', 'Dashboard Dosen')
@section('header-title', 'Dashboard')

@section('content')
<div class="space-y-6">

    {{-- ═══ GREETING BANNER ═══ --}}
    <div class="uncp-greeting-banner">
        <p class="uncp-greeting-text">{{ $greeting }}, {{ auth()->user()->name }}.</p>
        <p class="uncp-greeting-sub">Portal Akademik — Pemantauan Reservasi Ruangan UNCP</p>
        <p class="uncp-greeting-date">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            {{ $todayFormatted }}
        </p>
    </div>

    {{-- ═══ STATS CARDS ═══ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- Total approved lintas dosen --}}
        <div class="uncp-stat-card--dosen">
            <div class="flex items-center justify-between mb-3">
                <span class="uncp-stat-card--dosen__label">Disetujui Umum</span>
                <div class="uncp-stat-card--dosen__icon uncp-stat-card--dosen__icon--primary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                </div>
            </div>
            <p class="uncp-stat-card--dosen__number">{{ number_format($approvalStats['total_approved']) }}</p>
            <p class="text-xs text-[#8FA898] mt-1">seluruh dosen</p>
        </div>

        {{-- Upcoming personal --}}
        <div class="uncp-stat-card--dosen">
            <div class="flex items-center justify-between mb-3">
                <span class="uncp-stat-card--dosen__label">Reservasi Saya</span>
                <div class="uncp-stat-card--dosen__icon uncp-stat-card--dosen__icon--success">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <p class="uncp-stat-card--dosen__number">{{ $upcomingPersonal }}</p>
            <p class="text-xs text-[#8FA898] mt-1">akan datang</p>
        </div>

        {{-- Unique rooms used --}}
        <div class="uncp-stat-card--dosen">
            <div class="flex items-center justify-between mb-3">
                <span class="uncp-stat-card--dosen__label">Ruangan Digunakan</span>
                <div class="uncp-stat-card--dosen__icon uncp-stat-card--dosen__icon--warning">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
            </div>
            <p class="uncp-stat-card--dosen__number">{{ number_format($approvalStats['unique_rooms']) }}</p>
            <p class="text-xs text-[#8FA898] mt-1">ruangan unik</p>
        </div>

        {{-- Personal pending --}}
        <div class="uncp-stat-card--dosen">
            <div class="flex items-center justify-between mb-3">
                <span class="uncp-stat-card--dosen__label">Menunggu Persetujuan</span>
                <div class="uncp-stat-card--dosen__icon uncp-stat-card--dosen__icon--info">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="uncp-stat-card--dosen__number">{{ $stats['pending_reservations'] }}</p>
            <p class="text-xs text-[#8FA898] mt-1">reservasi saya</p>
        </div>
    </div>

    {{-- ═══ QUICK ACTIONS ═══ --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('reservations.create') }}" class="uncp-quick-action-btn">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Ajukan Reservasi
        </a>
        <a href="{{ route('dosen.room-approvals.index') }}" class="uncp-quick-action-btn">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
            Persetujuan Ruangan
        </a>
        <a href="{{ route('calendar.index') }}" class="uncp-quick-action-btn">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Jadwal Ruangan
        </a>
        <a href="{{ route('reservations.index') }}" class="uncp-quick-action-btn">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            Reservasi Saya
        </a>
    </div>

    {{-- ═══ APPROVED RESERVATIONS (MAIN) ═══ --}}
    <div class="bg-white border border-[#E0E9E2] rounded-xl overflow-hidden shadow-sm">
        <div class="uncp-section-bar">
            <div>
                <h2 class="uncp-section-bar__title">Daftar Ruangan yang Telah Disetujui</h2>
                <p class="uncp-section-bar__sub">Seluruh reservasi yang telah disetujui Admin UNCP Room</p>
            </div>
            <a href="{{ route('dosen.room-approvals.index') }}" class="text-xs text-[#087A43] hover:text-[#066536] font-medium whitespace-nowrap">Lihat semua &rarr;</a>
        </div>

        {{-- Filter toolbar --}}
        <form method="GET" action="{{ route('dashboard') }}" class="uncp-filter-bar" role="search">
            <div class="uncp-filter-field">
                <svg class="uncp-filter-field__icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
                <label for="dosen-search" class="sr-only">Cari nama dosen</label>
                <input id="dosen-search" type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari nama dosen..." class="uncp-input">
            </div>

            <label for="dosen-building" class="sr-only">Filter gedung</label>
            <select id="dosen-building" name="building" class="uncp-select">
                <option value="">Semua Gedung</option>
                @foreach ($buildings as $b)
                <option value="{{ $b->id }}" {{ (string) request('building') === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>

            <label for="dosen-date" class="sr-only">Filter tanggal</label>
            <input id="dosen-date" type="date" name="date" value="{{ request('date') }}" class="uncp-input">

            <button type="submit"
                    class="px-4 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-semibold rounded-lg transition-colors shadow-sm">
                Cari
            </button>
            @if (request('search') || request('date') || request('building'))
            <a href="{{ route('dashboard') }}" class="uncp-filter-reset">
                Reset
            </a>
            @endif
        </form>

        @if ($approvedReservations->isEmpty())
        <div class="uncp-empty--dosen">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            @if (request('search') || request('date') || request('building'))
            <p>Tidak ada reservasi disetujui yang cocok dengan pencarian atau filter Anda.</p>
            @else
            <p>Belum ada reservasi ruangan yang disetujui Admin.</p>
            @endif
        </div>
        @else
        {{-- Mobile: daftar berbentuk card --}}
        <div class="md:hidden divide-y divide-[#EDF3EE]">
            @foreach ($approvedReservations as $reservation)
            <article class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 shrink-0 rounded-full bg-[#D1F2DB] text-[#066536] text-xs font-bold flex items-center justify-center">
                            {{ strtoupper(substr($reservation->user?->name ?? 'D', 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="font-semibold text-[#102B22] text-sm truncate">{{ $reservation->user?->name ?? '-' }}</p>
                            <p class="text-[11px] text-[#8FA898] truncate">{{ $reservation->room?->building?->name ?? '-' }}</p>
                        </div>
                    </div>
                    <span class="uncp-badge uncp-badge--approved text-[10px] shrink-0">Disetujui</span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-[#8FA898] font-semibold">Ruangan</p>
                        <p class="text-xs font-medium text-[#102B22]">{{ $reservation->room?->name ?? '-' }}</p>
                        @if ($reservation->room?->code)
                        <p class="text-[10px] font-mono text-[#8FA898]">{{ $reservation->room->code }}</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-[#8FA898] font-semibold">Tanggal</p>
                        <p class="text-xs font-medium text-[#102B22]">{{ $reservation->reservation_date?->format('d M Y') }}</p>
                        <p class="text-[10px] text-[#8FA898]">{{ substr($reservation->start_time, 0, 5) }} – {{ substr($reservation->end_time, 0, 5) }}</p>
                    </div>
                </div>

                <div>
                    <p class="text-[10px] uppercase tracking-wide text-[#8FA898] font-semibold">Tujuan</p>
                    <p class="text-xs text-[#64756B] line-clamp-2">{{ $reservation->purpose }}</p>
                </div>

                <a href="{{ route('dosen.room-approvals.show', $reservation) }}"
                   class="inline-flex items-center justify-center w-full py-2 text-xs font-semibold text-[#087A43] border border-[#C9E6D5] rounded-lg hover:bg-[#E8F5ED] transition-colors">
                    Lihat Detail
                </a>
            </article>
            @endforeach
        </div>

        {{-- Desktop: tabel --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] bg-[#F8FAF9] text-xs font-semibold text-[#64756B] uppercase tracking-wide">
                        <th class="text-left py-3 px-5">Pemohon</th>
                        <th class="text-left py-3 px-5">Ruangan</th>
                        <th class="text-left py-3 px-5 hidden md:table-cell">Gedung</th>
                        <th class="text-left py-3 px-5">Tanggal</th>
                        <th class="text-left py-3 px-5 hidden lg:table-cell">Waktu</th>
                        <th class="text-left py-3 px-5 hidden xl:table-cell">Tujuan</th>
                        <th class="text-left py-3 px-5">Status</th>
                        <th class="text-right py-3 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EDF3EE]">
                    @foreach ($approvedReservations as $reservation)
                    <tr class="uncp-table-row-hover transition-colors">
                        <td class="py-3 px-5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 shrink-0 rounded-full bg-[#D1F2DB] text-[#066536] text-xs font-bold flex items-center justify-center">
                                    {{ strtoupper(substr($reservation->user?->name ?? 'D', 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium text-[#102B22] truncate text-xs">{{ $reservation->user?->name ?? '-' }}</p>
                                    <p class="text-[10px] text-[#8FA898] md:hidden">{{ $reservation->room?->building?->name ?? '-' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-5 text-[#64756B]">
                            <span class="font-medium text-[#102B22] text-xs block">{{ $reservation->room?->name ?? '-' }}</span>
                            @if ($reservation->room?->code)
                            <span class="text-[10px] text-[#8FA898] font-mono">{{ $reservation->room->code }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-5 text-[#64756B] hidden md:table-cell text-xs">{{ $reservation->room?->building?->name ?? '-' }}</td>
                        <td class="py-3 px-5 whitespace-nowrap">
                            <span class="font-medium text-[#102B22] text-xs">{{ $reservation->reservation_date?->format('d M Y') }}</span>
                            <span class="block text-[10px] text-[#8FA898] lg:hidden">{{ substr($reservation->start_time, 0, 5) }} – {{ substr($reservation->end_time, 0, 5) }}</span>
                        </td>
                        <td class="py-3 px-5 text-[#64756B] whitespace-nowrap hidden lg:table-cell text-xs">{{ substr($reservation->start_time, 0, 5) }} – {{ substr($reservation->end_time, 0, 5) }}</td>
                        <td class="py-3 px-5 text-[#64756B] hidden xl:table-cell max-w-[200px]">
                            <span class="block truncate text-xs" title="{{ $reservation->purpose }}">{{ $reservation->purpose }}</span>
                        </td>
                        <td class="py-3 px-5">
                            <span class="uncp-badge uncp-badge--approved text-[10px]">Disetujui</span>
                        </td>
                        <td class="py-3 px-5 text-right">
                            <a href="{{ route('dosen.room-approvals.show', $reservation) }}"
                               class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors">Detail</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($approvedReservations->hasPages())
        <div class="px-5 py-4 border-t border-[#E0E9E2] bg-[#F8FAF9]">
            {{ $approvedReservations->links() }}
        </div>
        @endif
        @endif
    </div>

    {{-- ═══ PERSONAL SUMMARY + RECENT ═══ --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- My reservation stats strip --}}
        <div class="lg:col-span-1 bg-white border border-[#E0E9E2] rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 border-b border-[#E0E9E2] bg-[#F8FAF9]">
                <h3 class="font-semibold text-sm text-[#102B22]">Ringkasan Reservasi Saya</h3>
            </div>
            <div class="p-5">
                <div class="space-y-3">
                    <div class="flex items-center justify-between py-2 border-b border-[#EDF3EE]">
                        <span class="text-xs text-[#64756B]">Total Reservasi</span>
                        <span class="text-lg font-bold text-[#102B22]">{{ $stats['total_reservations'] }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-[#EDF3EE]">
                        <span class="text-xs text-[#64756B]">Disetujui</span>
                        <span class="text-lg font-bold text-green-600">{{ $stats['approved_reservations'] }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-[#EDF3EE]">
                        <span class="text-xs text-[#64756B]">Menunggu</span>
                        <span class="text-lg font-bold text-amber-500">{{ $stats['pending_reservations'] }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-[#EDF3EE]">
                        <span class="text-xs text-[#64756B]">Ditolak / Selesai</span>
                        <span class="text-lg font-bold text-[#64756B]">{{ $stats['rejected_reservations'] + $stats['cancelled_reservations'] + $stats['expired_reservations'] }}</span>
                    </div>
                </div>
                <a href="{{ route('reservations.index') }}" class="mt-4 flex items-center justify-center gap-1.5 w-full py-2 text-xs font-medium text-[#087A43] hover:text-[#066536] border border-[#C9E6D5] rounded-lg hover:bg-[#E8F5ED] transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    Lihat Semua Reservasi
                </a>
            </div>
        </div>

        {{-- Recent reservations --}}
        <div class="lg:col-span-2 bg-white border border-[#E0E9E2] rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 border-b border-[#E0E9E2] bg-[#F8FAF9] flex items-center justify-between">
                <h3 class="font-semibold text-sm text-[#102B22]">Riwayat Reservasi Terbaru Saya</h3>
                <a href="{{ route('reservations.index') }}" class="text-xs text-[#087A43] hover:text-[#066536] font-medium">Lihat semua &rarr;</a>
            </div>
            @if ($recentReservations->isEmpty())
            <div class="p-10 text-center">
                <svg class="w-10 h-10 mx-auto text-[#C9D6CE] mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <p class="text-sm text-[#8FA898]">Anda belum memiliki riwayat reservasi.</p>
                <a href="{{ route('reservations.create') }}"
                   class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-medium rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Ajukan Reservasi Pertama
                </a>
            </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-[#EDF3EE] text-xs font-semibold text-[#64756B] uppercase tracking-wide">
                            <th class="text-left py-3 px-5">Tanggal</th>
                            <th class="text-left py-3 px-5">Ruangan</th>
                            <th class="text-left py-3 px-5 hidden md:table-cell">Waktu</th>
                            <th class="text-left py-3 px-5 hidden lg:table-cell">Tujuan</th>
                            <th class="text-left py-3 px-5">Status</th>
                            <th class="text-right py-3 px-5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EDF3EE]">
                        @foreach ($recentReservations as $r)
                        <tr class="hover:bg-[#F8FAF9] transition-colors">
                            <td class="py-3 px-5 font-medium text-[#102B22] whitespace-nowrap text-xs">{{ $r->reservation_date?->format('d M Y') }}</td>
                            <td class="py-3 px-5 text-[#64756B]">
                                <div class="font-medium text-[#102B22] text-xs">{{ $r->room?->name ?? '-' }}</div>
                                <div class="text-[10px] text-[#8FA898]">{{ $r->room?->building?->name ?? 'Gedung' }}</div>
                            </td>
                            <td class="py-3 px-5 text-[#8FA898] text-xs hidden md:table-cell">{{ substr($r->start_time, 0, 5) }} – {{ substr($r->end_time, 0, 5) }}</td>
                            <td class="py-3 px-5 text-[#8FA898] text-xs truncate max-w-[160px] hidden lg:table-cell">{{ $r->purpose }}</td>
                            <td class="py-3 px-5">
                                @php
                                    $statusLabels = [
                                        'pending'   => 'Menunggu',
                                        'approved'  => 'Disetujui',
                                        'rejected'  => 'Ditolak',
                                        'cancelled' => 'Dibatalkan',
                                        'expired'   => 'Kedaluwarsa',
                                    ];
                                    $badge = match($r->status) {
                                        'pending'   => 'bg-amber-50 text-amber-700 border border-amber-200',
                                        'approved'  => 'bg-green-50 text-green-700 border border-green-200',
                                        'rejected'  => 'bg-red-50 text-red-700 border border-red-200',
                                        'cancelled' => 'bg-gray-100 text-gray-600 border border-gray-200',
                                        'expired'   => 'bg-gray-100 text-gray-500 border border-gray-200',
                                        default     => 'bg-gray-100 text-gray-600 border border-gray-200',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold {{ $badge }}">{{ $statusLabels[$r->status] ?? ucfirst($r->status) }}</span>
                            </td>
                            <td class="py-3 px-5 text-right">
                                <a href="{{ route('reservations.show', $r) }}" class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors">Detail</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

</div>
@endsection
