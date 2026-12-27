<div class="uncp-card overflow-x-auto">
    <table class="calendar-week-table uncp-table w-full">
        <thead>
            <tr>
                <th class="w-40 sticky left-0 z-10 bg-[#FFFFFF] border-r-2 border-[#E0E9E2]">Ruangan</th>
                @foreach ($dates as $index => $date)
                @php
                    $carbon   = \Carbon\Carbon::parse($date)->locale('id');
                    $isToday  = $carbon->isToday();
                    $dayName  = $carbon->isoFormat('dddd');
                    $dayLabel = $carbon->isoFormat('D MMMM');
                @endphp
                <th class="day-header {{ $isToday ? 'today-col' : '' }} text-center py-3 px-2">
                    <span class="day-name">{{ $dayName }}</span>
                    <span class="day-date">{{ $dayLabel }}</span>
                    @if ($isToday)
                    <span class="mt-1 inline-block w-1.5 h-1.5 rounded-full bg-[#087A43]"></span>
                    @endif
                </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rooms as $room)
            <tr>
                <td class="room-label sticky left-0 bg-[#FFFFFF] z-10 py-3 px-4 border-r-2 border-[#E0E9E2]">
                    {{ $room->name }}
                    <span>{{ $room->capacity }} org</span>
                </td>
                @foreach ($dates as $index => $date)
                @php
                    $carbon       = \Carbon\Carbon::parse($date);
                    $isToday      = $carbon->isToday();
                    $mappedDay    = match($carbon->isoFormat('dddd')) {
                        'Senin' => 'senin', 'Selasa' => 'selasa', 'Rabu' => 'rabu',
                        'Kamis' => 'kamis', 'Jumat' => 'jumat', 'Sabtu' => 'sabtu', default => null,
                    };
                    $schedItems   = $schedules->filter(fn($s) => $s->room_id === $room->id && $s->day === $mappedDay && $s->effective_start_date?->format('Y-m-d') <= $date && $s->effective_end_date?->format('Y-m-d') >= $date);
                    $resItems     = $reservations->filter(fn($r) => $r->reservation_date?->format('Y-m-d') === $date && $r->room_id === $room->id);
                    $holiday      = $holidays->first(fn($h) => \Carbon\Carbon::parse($h->date)->format('Y-m-d') === $date);
                    $quickReserveCell = $quickReserveDates[$date] ?? ['date' => null, 'enabled' => false, 'disabled_reason' => 'Tidak ada tanggal tersedia'];
                @endphp
                <td class="day-cell {{ $isToday ? 'today-col-bg' : '' }}">
                    {{-- Holiday indicator --}}
                    @if ($holiday)
                    <div class="calendar-holiday-badge" title="{{ $holiday->name }}">
                        🏛️ {{ $holiday->name }}
                    </div>
                    @endif
                    {{-- Schedules --}}
                    @foreach ($schedItems as $sched)
                    <div class="calendar-week-event calendar-week-event--schedule"
                         title="{{ $sched->subject_name }} ({{ $sched->start_time }}–{{ $sched->end_time }})">
                        {{ $sched->start_time }} {{ Str::limit($sched->subject_name, 12) }}
                    </div>
                    @endforeach
                    {{-- Reservations --}}
                    @foreach ($resItems as $res)
                    @php $rc = $res->status === 'approved' ? 'reservation-approved' : 'reservation-pending'; @endphp
                    <div class="calendar-week-event calendar-week-event--{{ $rc }}"
                         title="{{ $res->purpose }} ({{ $res->start_time }}–{{ $res->end_time }}) · {{ $res->participant_count }} org">
                        {{ $res->start_time }} {{ Str::limit($res->purpose, 10) }}
                    </div>
                    @endforeach
                    @if ($showQuickReserve ?? false)
                    <div class="mt-2 pt-2 border-t border-[#E0E9E2]/80">
                        @include('calendar.partials.quick-reserve-button', [
                            'room' => $room,
                            'date' => $quickReserveCell['date'],
                            'enabled' => $quickReserveCell['enabled'],
                            'disabledReason' => $quickReserveCell['disabled_reason'],
                            'showDateCaption' => false,
                            'compact' => true,
                        ])
                    </div>
                    @endif
                </td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- Mobile card fallback --}}
<div class="md:hidden space-y-4 mt-4">
    @foreach ($rooms as $room)
    <div class="uncp-card p-4">
        <h4 class="font-semibold text-sm text-[#102B22] mb-3 flex items-center gap-2">
            {{ $room->name }}
            <span class="text-xs font-normal text-[#8FA898]">{{ $room->capacity }} orang</span>
        </h4>
        <div class="space-y-2">
            @foreach ($dates as $date)
            @php
                $carbon     = \Carbon\Carbon::parse($date);
                $mappedDay  = match($carbon->isoFormat('dddd')) {
                    'Senin' => 'senin', 'Selasa' => 'selasa', 'Rabu' => 'rabu',
                    'Kamis' => 'kamis', 'Jumat' => 'jumat', 'Sabtu' => 'sabtu', default => null,
                };
                $dScheds    = $schedules->filter(fn($s) => $s->room_id === $room->id && $s->day === $mappedDay && $s->effective_start_date?->format('Y-m-d') <= $date && $s->effective_end_date?->format('Y-m-d') >= $date);
                $dRes       = $reservations->filter(fn($r) => $r->reservation_date?->format('Y-m-d') === $date && $r->room_id === $room->id);
                $dHoliday   = $holidays->first(fn($h) => \Carbon\Carbon::parse($h->date)->format('Y-m-d') === $date);
                $isToday    = $carbon->isToday();
            @endphp
            @if (!$dScheds->isEmpty() || !$dRes->isEmpty() || $dHoliday)
            <div class="pl-3 border-l-2 {{ $isToday ? 'border-[#087A43] bg-[rgba(99,102,241,0.06)]' : 'border-[#E0E9E2] bg-[#FFFFFF]/[50]' }} rounded-r-lg py-2 px-3">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-semibold text-[#102B22]">{{ $carbon->isoFormat('dddd') }}</span>
                    <span class="text-[11px] text-[#8FA898]">{{ $carbon->format('d M Y') }}</span>
                </div>
                @if ($dHoliday)
                <div class="calendar-holiday-badge mb-1.5">🏛️ {{ $dHoliday->name }}</div>
                @endif
                @foreach ($dScheds as $sched)
                <div class="calendar-week-event calendar-week-event--schedule mb-1">
                    {{ $sched->start_time }}–{{ $sched->end_time }} {{ $sched->subject_name }}
                </div>
                @endforeach
                @foreach ($dRes as $res)
                @php $rc = $res->status === 'approved' ? 'reservation-approved' : 'reservation-pending'; @endphp
                <div class="calendar-week-event calendar-week-event--{{ $rc }}">
                    {{ $res->start_time }}–{{ $res->end_time }} {{ $res->purpose }}
                </div>
                @endforeach
            </div>
            @endif
            @endforeach
        </div>
        @if ($showQuickReserve ?? false)
        <div class="mt-4 pt-3 border-t border-[#E0E9E2]">
            @include('calendar.partials.quick-reserve-button', [
                'room' => $room,
                'date' => $quickReserveWeekAnchor['date'] ?? null,
                'enabled' => $quickReserveWeekAnchor['enabled'] ?? false,
                'disabledReason' => $quickReserveWeekAnchor['disabled_reason'] ?? null,
                'showDateCaption' => true,
            ])
        </div>
        @endif
    </div>
    @endforeach
</div>