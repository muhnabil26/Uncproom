@extends('layouts.dashboard')

@section('title', 'Dashboard Petugas Lab')
@section('header-title', 'Petugas Lab')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22]">Dashboard Petugas Laboratorium</h2>
            <p class="text-sm text-[#8FA898] mt-0.5">Kelola permohonan dan ketersediaan laboratorium yang ditugaskan kepada Anda.</p>
        </div>
        <a href="{{ route('reservations.index') }}"
           class="px-3.5 py-2 bg-[#087A43] hover:bg-[#066536] text-white text-sm font-medium rounded-lg transition-colors shadow-lg shadow-[#087A43]/[25] inline-block text-center">
            Semua Reservasi
        </a>
    </div>

    {{-- STATS --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="uncp-stat-card bg-white border border-[rgba(226,232,240,0.85)] rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-[#8FA898] uppercase tracking-wider">Lab Ditugaskan</span>
                <div class="w-8 h-8 rounded-lg bg-[#16A34A]/15 flex items-center justify-center">
                    <svg class="w-4 h-4 text-[#16A34A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['total_assigned_labs'] }}</p>
            <p class="text-xs text-[#8FA898] mt-1">Ruang lab di bawah wewenang</p>
        </div>

        <div class="uncp-stat-card bg-yellow-500/10 border border-yellow-500/20 rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-yellow-400 uppercase tracking-wider">Menunggu Persetujuan</span>
                <div class="w-8 h-8 rounded-lg bg-yellow-500/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['pending_reservations'] }}</p>
            <p class="text-xs text-yellow-500/70 mt-1">Perlu verifikasi Anda</p>
        </div>

        <div class="uncp-stat-card bg-green-500/10 border border-green-500/20 rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-green-400 uppercase tracking-wider">Disetujui</span>
                <div class="w-8 h-8 rounded-lg bg-green-500/20 flex items-center justify-center">
                    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['approved_reservations'] }}</p>
            <p class="text-xs text-green-500/70 mt-1">Reservasi aktif</p>
        </div>

        <div class="uncp-stat-card bg-white border border-[rgba(226,232,240,0.85)] rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-[#8FA898] uppercase tracking-wider">Total Reservasi</span>
                <div class="w-8 h-8 rounded-lg bg-[#087A43]/15 flex items-center justify-center">
                    <svg class="w-4 h-4 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-[#102B22]">{{ $stats['total_reservations'] }}</p>
            <p class="text-xs text-[#8FA898] mt-1">Semua riwayat lab</p>
        </div>
    </div>

    {{-- ASSIGNED LABS --}}
    <div class="bg-white border border-[rgba(226,232,240,0.85)] rounded-xl p-5">
        <h3 class="font-semibold text-[#102B22] text-sm mb-4">Laboratorium yang Anda Kelola</h3>
        @if ($assignedLabs->isEmpty())
        <div class="text-sm text-[#8FA898] py-4">Anda belum ditugaskan ke laboratorium manapun. Hubungi admin tanpa penugasan lab untuk penugasan.</div>
        @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach ($assignedLabs as $lab)
            <a href="{{ route('rooms.show', $lab) }}"
               class="uncp-stat-card block p-4 border border-[rgba(226,232,240,0.85)] hover:border-[#16A34A]/[30] rounded-lg bg-[#FFFFFF] hover:bg-[var(--color-primary-muted)] transition-all group">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h4 class="font-medium text-sm text-[#102B22] truncate group-hover:text-[#16A34A] transition-colors">{{ $lab->name }}</h4>
                        <p class="text-xs text-[#8FA898] mt-0.5">{{ $lab->building?->name ?? 'Gedung' }} &middot; {{ $lab->capacity }} org</p>
                    </div>
                    <svg class="w-4 h-4 text-[#64756B] group-hover:text-[#16A34A] transition-colors shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </div>
            </a>
            @endforeach
        </div>
        @endif
    </div>

    {{-- PENDING APPROVALS --}}
    <div class="bg-white border border-[rgba(226,232,240,0.85)] rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E0E9E2] flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-yellow-400 animate-pulse-subtle"></span>
            <h3 class="font-semibold text-[#102B22] text-sm">Permohonan Menunggu Persetujuan Anda</h3>
        </div>
        @if ($pendingApprovals->isEmpty())
        <div class="p-8 text-center text-sm text-[#8FA898]">Tidak ada permohonan reservasi yang menunggu persetujuan saat ini.</div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] text-xs font-medium text-[#8FA898]">
                        <th class="text-left py-3 px-5">Tanggal</th>
                        <th class="text-left py-3 px-5">Pemohon</th>
                        <th class="text-left py-3 px-5">Lab</th>
                        <th class="text-left py-3 px-5 hidden md:table-cell">Waktu</th>
                        <th class="text-left py-3 px-5 hidden lg:table-cell">Tujuan</th>
                        <th class="text-right py-3 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[rgba(226,232,240,0.85)]">
                    @foreach ($pendingApprovals as $r)
                    <tr class="hover:bg-[var(--color-primary-muted)] transition-colors">
                        <td class="py-3 px-5 font-medium text-[#102B22] whitespace-nowrap">{{ $r->reservation_date?->format('d M Y') }}</td>
                        <td class="py-3 px-5 text-[#64756B]">{{ $r->user?->name ?? '-' }}</td>
                        <td class="py-3 px-5 text-[#64756B] font-medium">{{ $r->room?->name ?? '-' }}</td>
                        <td class="py-3 px-5 text-[#8FA898] text-xs hidden md:table-cell">{{ $r->start_time }} � {{ $r->end_time }}</td>
                        <td class="py-3 px-5 text-[#8FA898] text-xs truncate max-w-[200px] hidden lg:table-cell">{{ $r->purpose }}</td>
                        <td class="py-3 px-5 text-right">
                            <a href="{{ route('reservations.show', $r) }}" class="text-[#087A43] hover:text-[#066536] text-xs font-medium transition-colors">Tinjau</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- RECENT ACTIVITY --}}
    <div class="bg-white border border-[rgba(226,232,240,0.85)] rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E0E9E2]">
            <h3 class="font-semibold text-[#102B22] text-sm">Riwayat Aktivitas Penggunaan Laboratorium</h3>
        </div>
        @if ($recentReservations->isEmpty())
        <div class="p-8 text-center text-sm text-[#8FA898]">Belum ada aktivitas reservasi lab.</div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#E0E9E2] text-xs font-medium text-[#8FA898]">
                        <th class="text-left py-3 px-5">Tanggal</th>
                        <th class="text-left py-3 px-5">Pemohon</th>
                        <th class="text-left py-3 px-5">Lab</th>
                        <th class="text-left py-3 px-5 hidden md:table-cell">Waktu</th>
                        <th class="text-left py-3 px-5">Status</th>
                        <th class="text-right py-3 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[rgba(226,232,240,0.85)]">
                    @foreach ($recentReservations as $r)
                    <tr class="hover:bg-[var(--color-primary-muted)] transition-colors">
                        <td class="py-3 px-5 font-medium text-[#102B22] whitespace-nowrap">{{ $r->reservation_date?->format('d M Y') }}</td>
                        <td class="py-3 px-5 text-[#64756B]">{{ $r->user?->name ?? '-' }}</td>
                        <td class="py-3 px-5 text-[#64756B]">{{ $r->room?->name ?? '-' }}</td>
                        <td class="py-3 px-5 text-[#8FA898] text-xs hidden md:table-cell">{{ $r->start_time }} � {{ $r->end_time }}</td>
                        <td class="py-3 px-5">
                            @php
                                $b = match($r->status) {
                                    'pending' => 'bg-yellow-500/15 text-yellow-300 border border-yellow-500/25',
                                    'approved' => 'bg-green-500/15 text-green-300 border border-green-500/25',
                                    'rejected' => 'bg-red-500/15 text-red-300 border border-red-500/25',
                                    'cancelled' => 'bg-[rgba(148,163,184,0.15)] text-[#64756B] border border-[rgba(148,163,184,0.25)]',
                                    'expired' => 'bg-slate-500/15 text-slate-300 border border-slate-500/25',
                                    default => 'bg-[rgba(148,163,184,0.15)] text-[#64756B] border border-[rgba(148,163,184,0.25)]',
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded-md text-xs font-medium {{ $b }}">{{ ucfirst($r->status) }}</span>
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
