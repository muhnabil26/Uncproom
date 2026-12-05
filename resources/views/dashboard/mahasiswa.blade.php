@extends('layouts.dashboard')

@section('title', 'Dashboard Mahasiswa')
@section('header-title', 'Mahasiswa')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Dashboard Mahasiswa</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Selamat datang, {{ auth()->user()->name }}. Ajukan dan pantau status permohonan reservasi ruangan kampus.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reservations.create') }}"
               class="px-4 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-medium rounded-lg transition-colors shadow-lg shadow-[#087A43]/[25] inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Ajukan Reservasi
            </a>
            <a href="{{ route('calendar.index') }}"
               class="px-3.5 py-2 bg-white hover:bg-[#FFFFFF] border border-[#E0E9E2] text-[#64756B] text-sm font-medium rounded-lg transition-colors">
                Kalender Ruangan
            </a>
        </div>
    </div>

    {{-- STATS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="uncp-stat-card bg-white border border-[rgba(226,232,240,0.85)] rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-[#8FA898] uppercase tracking-wider">Total Reservasi</span>
                <div class="w-8 h-8 rounded-lg bg-[#087A43]/15 flex items-center justify-center">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['total_reservations'] }}</p>
            <a href="{{ route('reservations.index') }}" class="text-xs text-[#087A43] hover:text-[#066536] mt-1 inline-block transition-colors">Lihat semua &rarr;</a>
        </div>

        <div class="uncp-stat-card bg-yellow-500/10 border border-yellow-500/20 rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-yellow-400 uppercase tracking-wider">Menunggu</span>
                <div class="w-8 h-8 rounded-lg bg-yellow-500/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['pending_reservations'] }}</p>
            <p class="text-xs text-yellow-500/70 mt-1">Sedang ditinjau</p>
        </div>

        <div class="uncp-stat-card bg-green-500/10 border border-green-500/20 rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-green-400 uppercase tracking-wider">Disetujui</span>
                <div class="w-8 h-8 rounded-lg bg-green-500/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['approved_reservations'] }}</p>
            <p class="text-xs text-green-500/70 mt-1">Dapat digunakan</p>
        </div>

        <div class="uncp-stat-card bg-white border border-[rgba(226,232,240,0.85)] rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-[#8FA898] uppercase tracking-wider">Ditolak / Selesai</span>
                <div class="w-8 h-8 rounded-lg bg-[rgba(148,163,184,0.15)] flex items-center justify-center">
                    <svg class="w-4 h-4 text-[#8FA898]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['rejected_reservations'] + $stats['cancelled_reservations'] + $stats['expired_reservations'] }}</p>
            <p class="text-xs text-[#8FA898] mt-1">Tolak: {{ $stats['rejected_reservations'] }} &middot; Batal: {{ $stats['cancelled_reservations'] }} &middot; Exp: {{ $stats['expired_reservations'] }}</p>
        </div>
    </div>

    {{-- RECENT TABLE --}}
    <div class="bg-white border border-[rgba(226,232,240,0.85)] rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E0E9E2] flex items-center justify-between">
            <h3 class="font-semibold text-[#102B22] text-sm">Riwayat Reservasi Terbaru Saya</h3>
            <a href="{{ route('reservations.index') }}" class="text-xs text-[#087A43] hover:text-[#066536] transition-colors">Lihat Semua &rarr;</a>
        </div>
        @if ($recentReservations->isEmpty())
        <div class="p-8 text-center">
            <p class="text-sm text-[#8FA898]">Anda belum memiliki permohonan reservasi ruangan.</p>
            <a href="{{ route('reservations.create') }}"
               class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-medium rounded-lg transition-colors shadow-lg shadow-[#087A43]/[25]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Ajukan Reservasi Sekarang
            </a>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] text-xs font-medium text-[#8FA898]">
                        <th class="text-left py-3 px-5">Tanggal</th>
                        <th class="text-left py-3 px-5">Pemohon</th>
                        <th class="text-left py-3 px-5">Ruangan</th>
                        <th class="text-left py-3 px-5 hidden md:table-cell">Waktu</th>
                        <th class="text-left py-3 px-5 hidden lg:table-cell">Tujuan</th>
                        <th class="text-left py-3 px-5 hidden xl:table-cell">Dosen Pengajar</th>
                        <th class="text-left py-3 px-5">Status</th>
                        <th class="text-right py-3 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[rgba(226,232,240,0.85)]">
                    @foreach ($recentReservations as $r)
                    <tr class="hover:bg-[var(--color-primary-muted)] transition-colors">
                        <td class="py-3 px-5 font-medium text-[#102B22] whitespace-nowrap">{{ $r->reservation_date?->format('d M Y') }}</td>
                        <td class="py-3 px-5 text-[#64756B]">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-6 h-6 shrink-0 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold flex items-center justify-center">
                                    {{ strtoupper(substr($r->user?->name ?? '-', 0, 1)) }}
                                </span>
                                <span class="text-xs font-medium text-[#102B22] truncate">{{ $r->user?->name ?? '-' }}</span>
                            </div>
                        </td>
                        <td class="py-3 px-5 text-[#64756B]">
                            <div class="font-medium text-[#102B22] text-xs">{{ $r->room?->name ?? '-' }}</div>
                            <div class="text-xs text-[#8FA898]">{{ $r->room?->building?->name ?? 'Gedung' }}</div>
                        </td>
                        <td class="py-3 px-5 text-[#8FA898] text-xs hidden md:table-cell">{{ $r->start_time }} – {{ $r->end_time }}</td>
                        <td class="py-3 px-5 text-[#8FA898] text-xs truncate max-w-[180px] hidden lg:table-cell">{{ $r->purpose }}</td>
                        <td class="py-3 px-5 text-[#8FA898] text-xs hidden xl:table-cell">
                            @if ($r->lecturer_name)
                            <span class="font-medium text-[#102B22]">Dosen: {{ $r->lecturer_name }}</span>
                            @else
                            -
                            @endif
                        </td>
                        <td class="py-3 px-5">
                            @php
                                $badge = match($r->status) {
                                    'pending' => 'bg-yellow-500/15 text-yellow-300 border border-yellow-500/25',
                                    'approved' => 'bg-green-500/15 text-green-300 border border-green-500/25',
                                    'rejected' => 'bg-red-500/15 text-red-300 border border-red-500/25',
                                    'cancelled' => 'bg-[rgba(148,163,184,0.15)] text-[#64756B] border border-[rgba(148,163,184,0.25)]',
                                    'expired' => 'bg-slate-500/15 text-slate-300 border border-slate-500/25',
                                    default => 'bg-[rgba(148,163,184,0.15)] text-[#64756B] border border-[rgba(148,163,184,0.25)]',
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded-md text-xs font-medium {{ $badge }}">{{ ucfirst($r->status) }}</span>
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
@endsection
