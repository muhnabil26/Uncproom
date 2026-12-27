@extends('layouts.app')

@section('title', 'Detail Reservasi')
@section('header-title', 'Detail Reservasi')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('reservations.index') }}" class="uncp-back">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="text-xl font-bold text-[#102B22]">Detail Reservasi</h2>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-4">
            <div class="uncp-card p-6 space-y-3">
                @php
                    $badge = match($reservation->status) {
                        'pending' => 'uncp-',
                        'approved' => 'uncp-badge--approved',
                        'rejected' => 'uncp-badge--rejected',
                        'cancelled' => 'uncp-badge--cancelled',
                        'expired' => 'uncp-badge--expired',
                        default => 'uncp-badge--info',
                    };
                    $label = match($reservation->status) {
                        'pending' => 'Pending',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'cancelled' => 'Dibatalkan',
                        'expired' => 'Kedaluwarsa',
                        default => $reservation->status,
                    };
                @endphp
                <span class="uncp-badge {{ $badge }}">{{ $label }}</span>

                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Tanggal</p>
                    <p class="font-medium text-[#102B22] mt-1">{{ $reservation->reservation_date?->format('l, d F Y') }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Waktu</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $reservation->start_time }} – {{ $reservation->end_time }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Ruangan</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $reservation->room?->name ?? '-' }} ({{ $reservation->room?->code ?? '' }})</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Dosen Pengajar</p>
                    @if ($reservation->lecturer_name)
                    <p class="text-sm font-medium text-[#102B22] mt-1">{{ $reservation->lecturer_name }}</p>
                    @else
                    <p class="text-sm text-[#8FA898] mt-1">-</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Pemohon</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $reservation->user?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Jumlah Peserta</p>
                    <p class="text-sm font-medium text-[#102B22] mt-1">{{ $reservation->participant_count }} orang</p>
                </div>
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Tujuan</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $reservation->purpose }}</p>
                </div>
                @if ($reservation->rejection_reason)
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Alasan Penolakan</p>
                    <p class="text-sm text-red-400 mt-1">{{ $reservation->rejection_reason }}</p>
                </div>
                @endif
                @if ($reservation->expire_at)
                <div>
                    <p class="text-xs text-[#8FA898] uppercase tracking-wide">Kadaluarsa</p>
                    <p class="text-sm text-[#8FA898] mt-1">{{ $reservation->expire_at?->format('d M Y H:i') }}</p>
                </div>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                @can('update', $reservation)
                @can('approve', $reservation)
                @if ($reservation->status === 'pending')
                <div class="space-y-2">
                    <form action="{{ route('reservations.update', $reservation) }}" method="POST" onsubmit="return confirm('Setujui reservasi ini?')">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="approved">
                        <button type="submit" class="uncp-btn-success w-full justify-center">Setujui</button>
                    </form>

                    <form action="{{ route('reservations.update', $reservation) }}" method="POST" onsubmit="return confirm('Tolak reservasi ini?')">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="rejected">
                        <input type="text" name="rejection_reason" required
                            placeholder="Alasan penolakan (wajib)"
                            class="uncp-input w-full mb-2">
                        <button type="submit" class="uncp-btn-danger w-full justify-center">Tolak</button>
                    </form>
                </div>
                @endif
                @endcan
                @if ($reservation->status === 'approved' && $reservation->verification_token)
                <a href="{{ route('qr.show', $reservation) }}" class="uncp-btn-primary w-full justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                    Lihat QR Code
                </a>
                @endif
                @if ($reservation->status === 'approved' || $reservation->status === 'pending')
                <form action="{{ route('reservations.update', $reservation) }}" method="POST" onsubmit="return confirm('Batalkan reservasi ini?')">
                    @csrf @method('PUT')
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="uncp-btn-secondary w-full justify-center">Batalkan</button>
                </form>
                @endif
                @endcan
                @can('delete', $reservation)
                <form action="{{ route('reservations.destroy', $reservation) }}" method="POST" onsubmit="return confirm('Hapus reservasi ini secara permanen?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="uncp-btn-danger w-full justify-center">Hapus</button>
                </form>
                @endcan
            </div>
        </div>

        <div class="lg:col-span-2 space-y-4">
            <h3 class="font-semibold text-[#102B22] flex items-center gap-2">
                <svg class="w-5 h-5 text-[#8FA898]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Timeline Riwayat Aktivitas
            </h3>

            @if ($reservation->logs->isEmpty())
            <div class="uncp-card p-8 text-center text-sm text-[#8FA898]">
                <svg class="w-10 h-10 mx-auto text-[#64756B] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Belum ada riwayat aktivitas untuk reservasi ini.
            </div>
            @else
            <div class="uncp-card p-6">
                <ol class="relative border-l border-[#E0E9E2] ml-3 space-y-6">
                    @foreach ($reservation->logs->sortByDesc('created_at') as $log)
                    @php
                        $color = match($log->action) {
                            'created' => 'blue',
                            'approved' => 'green',
                            'rejected' => 'red',
                            'cancelled' => 'yellow',
                            'expired' => 'gray',
                            default => 'indigo',
                        };
                        $actionName = match($log->action) {
                            'created' => 'Pengajuan Dibuat',
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            'cancelled' => 'Dibatalkan',
                            'expired' => 'Kedaluwarsa Otomatis',
                            default => ucfirst($log->action),
                        };
                    @endphp
                    <li class="ml-6">
                        <span class="absolute -left-3 flex items-center justify-center w-6 h-6 bg-{{ $color }}-500/15 rounded-full ring-4 ring-[#FFFFFF] text-{{ $color }}-400">
                            <span class="w-2 h-2 bg-{{ $color }}-400 rounded-full"></span>
                        </span>
                        <div class="p-4 bg-[#FFFFFF] rounded-lg border border-[rgba(226,232,240,0.85)]">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded bg-{{ $color }}-500/15 text-{{ $color }}-400">
                                        {{ $actionName }}
                                    </span>
                                    <span class="text-xs text-[#8FA898]">
                                        oleh <span class="font-medium text-[#64756B]">{{ $log->actor?->name ?? 'Sistem Otomatis' }}</span>
                                    </span>
                                </div>
                                <time class="text-xs text-[#8FA898] whitespace-nowrap">{{ $log->created_at?->format('d M Y, H:i') }} WIB</time>
                            </div>

                            @if ($log->status_before || $log->status_after)
                            <div class="text-xs text-[#8FA898] flex items-center gap-1.5 mb-2">
                                <span>Status:</span>
                                <span class="font-mono bg-[#FFFFFF] px-1.5 py-0.5 rounded border border-[#E0E9E2] text-[#8FA898]">{{ $log->status_before ?? '—' }}</span>
                                <span>&rarr;</span>
                                <span class="font-mono bg-[#FFFFFF] px-1.5 py-0.5 rounded border border-[#E0E9E2] text-[#102B22] font-semibold">{{ $log->status_after ?? '—' }}</span>
                            </div>
                            @endif

                            @if ($log->note)
                            <p class="text-xs text-[#8FA898] bg-[#FFFFFF] p-2 rounded border border-[rgba(226,232,240,0.85)]">{{ $log->note }}</p>
                            @endif
                        </div>
                    </li>
                    @endforeach
                </ol>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
