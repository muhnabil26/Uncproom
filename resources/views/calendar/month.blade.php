@php
    $monthStart = \Carbon\Carbon::createFromDate($year, $month, 1)->locale('id');
    $prevMonthDate = $monthStart->copy()->subMonthNoOverflow();
    $nextMonthDate = $monthStart->copy()->addMonthNoOverflow();
    $navBase = array_filter([
        'view' => 'month',
        'building' => $buildingId ?: null,
        'room' => $roomId ?: null,
    ], fn ($value) => $value !== null && $value !== '');
    $prevMonthUrl = route('calendar.index', $navBase + ['year' => $prevMonthDate->year, 'month' => $prevMonthDate->month]);
    $nextMonthUrl = route('calendar.index', $navBase + ['year' => $nextMonthDate->year, 'month' => $nextMonthDate->month]);
    $currentMonthUrl = route('calendar.index', $navBase + ['year' => now()->year, 'month' => now()->month]);
@endphp

<div class="space-y-4">
    {{-- Month navigation: previous / next / current month --}}
    <div class="uncp-card p-3 sm:p-4 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ $prevMonthUrl }}"
               class="calendar-month-nav-btn"
               aria-label="Bulan sebelumnya" title="Bulan sebelumnya">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h3 class="text-sm sm:text-base font-bold text-[#102B22] min-w-[8.5rem] text-center">{{ $monthStart->isoFormat('MMMM Y') }}</h3>
            <a href="{{ $nextMonthUrl }}"
               class="calendar-month-nav-btn"
               aria-label="Bulan berikutnya" title="Bulan berikutnya">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <a href="{{ $currentMonthUrl }}" class="calendar-month-today-btn">Hari Ini</a>
    </div>

    @include('calendar.partials.month-grid', [
        'monthWeeks' => $monthWeeks,
        'monthDayMeta' => $monthDayMeta,
        'selectedDate' => $selectedDate,
        'year' => $year,
        'month' => $month,
        'buildingId' => $buildingId,
        'roomId' => $roomId,
    ])

    {{-- Selected day detail: reuses the existing day view room cards --}}
    @if ($selectedDate !== null)
        @include('calendar.day', [
            'date' => $selectedDate,
            'holiday' => $holiday,
            'rooms' => $rooms,
            'schedules' => $selectedSchedules,
            'reservations' => $selectedReservations,
            'showQuickReserve' => $showQuickReserve,
            'quickReserveDay' => $quickReserveDay,
            'showDateCaption' => true,
        ])
    @else
        <div class="uncp-card p-6">
            <h3 class="text-base font-bold text-[#102B22] leading-tight">Tidak ada tanggal tersedia</h3>
            <p class="text-xs text-[#8FA898] mt-1">Pilih tanggal pada kalender untuk melihat ketersediaan ruangan. Reservasi kelas hanya dapat diajukan untuk tanggal mendatang yang bukan hari libur.</p>
            @if ($showQuickReserve ?? false)
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mt-5">
                @foreach ($rooms as $room)
                <div class="calendar-day-room-card flex flex-col">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h4 class="font-semibold text-sm text-[#102B22]">{{ $room->name }}</h4>
                            <p class="text-[11px] text-[#8FA898] mt-0.5">
                                {{ $room->capacity }} orang · {{ ucfirst($room->type) }}
                                @if ($room->building)
                                    · <span class="text-[#087A43]">{{ $room->building->name }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="mt-auto pt-3 border-t border-[#E0E9E2]">
                        @include('calendar.partials.quick-reserve-button', [
                            'room' => $room,
                            'date' => $quickReserveMonthAnchor['date'] ?? null,
                            'enabled' => $quickReserveMonthAnchor['enabled'] ?? false,
                            'disabledReason' => $quickReserveMonthAnchor['disabled_reason'] ?? null,
                            'showDateCaption' => false,
                        ])
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    @endif
</div>
