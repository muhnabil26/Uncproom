@extends('layouts.app')

@section('title', 'Proses Reservasi')
@section('header-title', 'Proses Reservasi')

@section('content')
<div class="max-w-lg space-y-6">
    <a href="{{ route('reservations.show', $reservation) }}" class="uncp-back">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali
    </a>
    <h2 class="text-xl font-bold text-[#102B22]">Proses Reservasi</h2>

    <div class="uncp-card p-6 space-y-4">
        <div class="bg-[#FFFFFF] rounded-lg p-4 text-sm space-y-1 border border-[#E0E9E2]">
            <p><strong class="text-[#102B22]">{{ $reservation->reservation_date?->format('d M Y') }}</strong> · <span class="text-[#8FA898]">{{ $reservation->start_time }} – {{ $reservation->end_time }}</span></p>
            <p>Ruangan: <strong class="text-[#102B22]">{{ $reservation->room?->name }}</strong></p>
            <p>Pemohon: <strong class="text-[#102B22]">{{ $reservation->user?->name }}</strong></p>
            <p class="text-[#8FA898]">Tujuan: {{ $reservation->purpose }}</p>
        </div>

        @error('status')<p class="uncp-error-text">{{ $message }}</p>@enderror

        @if ($reservation->status === 'pending')
        <div class="space-y-3">
            {{-- Approve --}}
            <form action="{{ route('reservations.update', $reservation) }}" method="POST" onsubmit="return confirm('Setujui reservasi ini?')">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="approved">
                <button type="submit" class="uncp-btn-success w-full justify-center">
                    Setujui Reservasi
                </button>
            </form>

            {{-- Reject --}}
            <form action="{{ route('reservations.update', $reservation) }}" method="POST" onsubmit="return confirm('Tolak reservasi ini?')">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="rejected">
                <div class="space-y-2">
                    <input type="text" name="rejection_reason" required
                        placeholder="Alasan penolakan (wajib)"
                        class="uncp-input w-full">
                    <button type="submit" class="uncp-btn-danger w-full justify-center">
                        Tolak Reservasi
                    </button>
                </div>
            </form>

            {{-- Cancel --}}
            <form action="{{ route('reservations.update', $reservation) }}" method="POST" onsubmit="return confirm('Batalkan reservasi ini?')">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="uncp-btn-secondary w-full justify-center">
                    Batalkan Reservasi
                </button>
            </form>
        </div>
        @elseif ($reservation->status === 'approved')
        <div class="space-y-3">
            {{-- Cancel (approved reservations can only be cancelled) --}}
            <form action="{{ route('reservations.update', $reservation) }}" method="POST" onsubmit="return confirm('Batalkan reservasi ini?')">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="uncp-btn-secondary w-full justify-center">
                    Batalkan Reservasi
                </button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
