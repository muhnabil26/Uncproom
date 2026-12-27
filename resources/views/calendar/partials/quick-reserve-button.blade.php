@if ($showQuickReserve ?? false)
@php
    $quickReserveEnabled = ($enabled ?? false) && is_string($date ?? null) && $date !== '';
    $quickReserveDisabledReason = $disabledReason ?? 'Tidak ada tanggal tersedia';
    $quickReserveDateLabel = $quickReserveEnabled
        ? \Carbon\Carbon::createFromFormat('!Y-m-d', $date)->locale('id')->isoFormat('D MMM YYYY')
        : null;
    $quickReserveCompact = $compact ?? false;
    $quickReserveButtonClasses = 'uncp-btn-primary w-full justify-center whitespace-nowrap text-center leading-tight '
        .($quickReserveCompact ? 'min-h-8 !gap-1 !px-2 !py-1.5 !text-[11px]' : 'min-h-9 gap-1.5 text-sm');
@endphp

<div class="w-full">
    @if ($quickReserveEnabled)
    <a href="{{ route('reservations.create', ['room_id' => $room->id, 'reservation_date' => $date]) }}"
       class="{{ $quickReserveButtonClasses }}"
       aria-label="Reservasi Kelas untuk {{ $room->name }} pada {{ $quickReserveDateLabel }}">
        <svg class="{{ $quickReserveCompact ? 'w-3.5 h-3.5' : 'w-4 h-4' }} shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 12v5m-2.5-2.5h5"/>
        </svg>
        <span>Reservasi Kelas</span>
    </a>
    @if ($showDateCaption ?? false)
    <p class="mt-1.5 text-[11px] font-medium leading-snug text-[#64756B]">
        Tanggal: {{ $quickReserveDateLabel }}
    </p>
    @endif
    @else
    <button type="button"
            disabled
            aria-disabled="true"
            title="{{ $quickReserveDisabledReason }}"
            aria-label="Reservasi Kelas untuk {{ $room->name }} tidak tersedia: {{ $quickReserveDisabledReason }}"
            class="{{ $quickReserveButtonClasses }} opacity-50 cursor-not-allowed">
        <svg class="{{ $quickReserveCompact ? 'w-3.5 h-3.5' : 'w-4 h-4' }} shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 12v5m-2.5-2.5h5"/>
        </svg>
        <span>Reservasi Kelas</span>
    </button>
    <p class="mt-1.5 text-[10px] font-medium leading-snug text-red-600">
        {{ $quickReserveDisabledReason }}
    </p>
    @endif
</div>
@endif
