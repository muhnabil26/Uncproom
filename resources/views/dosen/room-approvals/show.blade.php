@extends('layouts.dashboard-dosen')

@section('title', 'Detail Persetujuan Ruangan')
@section('header-title', 'Detail Persetujuan Ruangan')

@section('content')
<div class="space-y-6 uncp-page-enter--dosen">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('dosen.room-approvals.index') }}"
               class="inline-flex items-center gap-1.5 text-sm text-[#64756B] hover:text-[#087A43] transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Kembali
            </a>
            <h2 class="text-xl font-bold text-[#102B22] truncate">Detail Reservasi Disetujui</h2>
        </div>
        <span class="uncp-badge uncp-badge--approved self-start sm:self-auto">Disetujui</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- RINGKASAN --}}
        <div class="lg:col-span-1 space-y-4">
            <div class="bg-white border border-[#E0E9E2] rounded-xl shadow-sm p-6 space-y-4">
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Nama Dosen</p>
                    <p class="font-semibold text-[#102B22] mt-1">{{ $reservation->user?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Ruangan</p>
                    <p class="text-sm text-[#102B22] font-medium mt-1">{{ $reservation->room?->name ?? '-' }}</p>
                    @if ($reservation->room?->code)
                    <p class="text-xs text-[#8FA898] font-mono mt-0.5">{{ $reservation->room->code }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Gedung</p>
                    <p class="text-sm text-[#64756B] mt-1">{{ $reservation->room?->building?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Tanggal Penggunaan</p>
                    <p class="text-sm text-[#102B22] font-medium mt-1">{{ $reservation->reservation_date?->translatedFormat('l, d F Y') }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Jam</p>
                    <p class="text-sm text-[#64756B] mt-1">{{ substr($reservation->start_time, 0, 5) }} – {{ substr($reservation->end_time, 0, 5) }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Status Persetujuan</p>
                    <span class="uncp-badge uncp-badge--approved mt-1.5">Disetujui Admin</span>
                </div>
            </div>

            <div class="bg-[#E8F5ED]/60 border border-[#C9E6D5] rounded-xl p-4 flex items-start gap-3">
                <svg class="w-5 h-5 text-[#087A43] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-xs text-[#64756B] leading-relaxed">
                    Halaman ini hanya menampilkan reservasi yang telah disetujui. Dosen tidak dapat mengubah atau menyetujui reservasi dosen lain.
                </p>
            </div>
        </div>

        {{-- DETAIL --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white border border-[#E0E9E2] rounded-xl shadow-sm p-6 space-y-5">
                <h3 class="font-semibold text-[#102B22] flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Informasi Penggunaan Ruangan
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-lg bg-[#F5F8F5] border border-[#E0E9E2]">
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Tanggal</p>
                        <p class="text-sm font-medium text-[#102B22] mt-1">{{ $reservation->reservation_date?->format('d M Y') }}</p>
                    </div>
                    <div class="p-4 rounded-lg bg-[#F5F8F5] border border-[#E0E9E2]">
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Waktu</p>
                        <p class="text-sm font-medium text-[#102B22] mt-1">{{ substr($reservation->start_time, 0, 5) }} – {{ substr($reservation->end_time, 0, 5) }}</p>
                    </div>
                    <div class="p-4 rounded-lg bg-[#F5F8F5] border border-[#E0E9E2]">
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Jumlah Peserta</p>
                        <p class="text-sm font-medium text-[#102B22] mt-1">{{ $reservation->participant_count }} orang</p>
                    </div>
                    <div class="p-4 rounded-lg bg-[#F5F8F5] border border-[#E0E9E2]">
                        <p class="text-xs text-[#8FA898] uppercase tracking-wide">Gedung</p>
                        <p class="text-sm font-medium text-[#102B22] mt-1">{{ $reservation->room?->building?->name ?? '-' }}</p>
                    </div>
                </div>

                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide mb-2">Tujuan Peminjaman</p>
                    <p class="text-sm text-[#102B22] leading-relaxed whitespace-pre-line p-4 rounded-lg bg-[#F5F8F5] border border-[#E0E9E2]">{{ $reservation->purpose }}</p>
                </div>
            </div>

            <div class="bg-white border border-[#E0E9E2] rounded-xl shadow-sm p-6">
                <h3 class="font-semibold text-[#102B22] flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-[#087A43]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    Ruangan
                </h3>
                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-[#8FA898] uppercase tracking-wide">Nama</dt>
                        <dd class="font-medium text-[#102B22] mt-1">{{ $reservation->room?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#8FA898] uppercase tracking-wide">Kode</dt>
                        <dd class="font-mono text-xs text-[#64756B] mt-1">{{ $reservation->room?->code ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#8FA898] uppercase tracking-wide">Gedung</dt>
                        <dd class="text-[#64756B] mt-1">{{ $reservation->room?->building?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[#8FA898] uppercase tracking-wide">Kapasitas</dt>
                        <dd class="text-[#64756B] mt-1">{{ $reservation->room?->capacity ? $reservation->room->capacity.' orang' : '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
