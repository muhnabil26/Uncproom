@extends('layouts.app')

@section('title', 'QR Code Reservasi')
@section('header-title', 'QR Code')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('reservations.show', $reservation) }}" class="uncp-back">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="text-xl font-bold text-[#102B22]">QR Code Reservasi</h2>
    </div>

    @if($reservation->status !== 'approved' || !$reservation->verification_token)
    <div class="uncp-alert uncp-alert--warning flex items-center gap-2">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        QR Code hanya dapat dibuat untuk reservasi dengan status <strong>Disetujui</strong>. Status saat ini: <span class="uncp-badge uncp- ml-1">{{ ucfirst($reservation->status) }}</span>
    </div>
    @else
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- QR Display -->
        <div class="uncp-card p-6">
            <h3 class="font-semibold text-[#102B22] mb-4">Scan QR Code untuk Verifikasi</h3>
            <div class="flex justify-center mb-6">
                @if ($qrCode)
                <img src="{{ $qrCode }}" alt="QR Code Reservasi" width="192" height="192" class="w-48 h-48 bg-[#FFFFFF] rounded-lg p-1">
                @else
                <div class="w-48 h-48 bg-[#FFFFFF] rounded-lg flex items-center justify-center text-[#8FA898] text-sm">QR Code tidak tersedia</div>
                @endif
            </div>
            <div class="text-center space-y-1">
                <p class="text-sm text-[#8FA898]">Token: <code class="font-mono text-xs bg-[#FFFFFF] px-2 py-0.5 rounded text-[#087A43]">{{ $reservation->verification_token }}</code></p>
                <p class="text-xs text-[#8FA898]">Simpan atau print QR code ini untuk verifikasi di lokasi.</p>
            </div>
        </div>

        <!-- Reservation Summary -->
        <div class="uncp-card p-6 space-y-4">
            <h3 class="font-semibold text-[#102B22]">Detail Reservasi</h3>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-[#8FA898]">Tanggal</span>
                    <span class="text-[#102B22] font-medium">{{ $reservation->reservation_date?->format('d F Y') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#8FA898]">Waktu</span>
                    <span class="text-[#102B22]">{{ $reservation->start_time }} – {{ $reservation->end_time }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#8FA898]">Ruangan</span>
                    <span class="text-[#102B22]">{{ $reservation->room?->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#8FA898]">Pemohon</span>
                    <span class="text-[#102B22]">{{ $reservation->user?->name ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#8FA898]">Peserta</span>
                    <span class="text-[#102B22]">{{ $reservation->participant_count }} orang</span>
                </div>
            </div>
            <div class="pt-4 border-t border-[rgba(226,232,240,0.85)]">
                <a href="{{ route('reservations.show', $reservation) }}" class="text-sm text-[#087A43] hover:text-[#066536] transition-colors">Kembali ke detail reservasi &rarr;</a>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
