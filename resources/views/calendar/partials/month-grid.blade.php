@php
    $weekdayLabels = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $cellBase = array_filter([
        'view' => 'month',
        'year' => $year,
        'month' => $month,
        'building' => $buildingId ?: null,
        'room' => $roomId ?: null,
    ], fn ($value) => $value !== null && $value !== '');
@endphp

<div class="uncp-card p-3 sm:p-4 overflow-x-auto">
    <div class="calendar-month-grid">
        @foreach ($weekdayLabels as $label)
        <div class="calendar-month-head">{{ $label }}</div>
        @endforeach

        @foreach ($monthWeeks as $week)
            @foreach ($week as $date)
                @if ($date === null)
                <div class="calendar-month-cell calendar-month-cell--empty" aria-hidden="true"></div>
                @else
                @php
                    $meta = $monthDayMeta[$date] ?? null;
                    $cellDate = \Carbon\Carbon::parse($date)->locale('id');
                    $isSelected = $selectedDate === $date;
                    $isToday = $meta['is_today'] ?? $cellDate->isToday();
                    $isPast = $meta['is_past'] ?? $cellDate->lt(\Carbon\Carbon::today());
                @endphp
                <a href="{{ route('calendar.index', $cellBase + ['selected' => $date]) }}"
                   class="calendar-month-cell{{ $isToday ? ' is-today' : '' }}{{ $isSelected ? ' is-selected' : '' }}{{ $isPast ? ' is-past' : '' }}"
                   aria-label="Pilih tanggal {{ $cellDate->isoFormat('dddd, D MMMM Y') }}"
                   @if ($isSelected) aria-current="date" @endif>
                    <span class="calendar-month-dayrow">
                        <span class="calendar-month-daynum">{{ (int) $cellDate->format('j') }}</span>
                        @if ($isToday)
                        <span class="calendar-month-today-dot" title="Hari ini" aria-hidden="true"></span>
                        @endif
                    </span>

                    @if ($meta !== null)
                    <span class="calendar-month-indicators">
                        @if ($meta['holiday'] !== null)
                        <span class="calendar-month-ind calendar-month-ind--holiday" title="Hari libur: {{ $meta['holiday'] }}">
                            <span class="calendar-month-dot"></span><span class="calendar-month-ind-count">Libur</span>
                        </span>
                        @endif
                        @if ($meta['schedules'] > 0)
                        <span class="calendar-month-ind calendar-month-ind--schedule" title="{{ $meta['schedules'] }} jadwal kuliah">
                            <span class="calendar-month-dot"></span><span class="calendar-month-ind-count">{{ $meta['schedules'] }}</span>
                        </span>
                        @endif
                        @if ($meta['pending'] > 0)
                        <span class="calendar-month-ind calendar-month-ind--pending" title="{{ $meta['pending'] }} reservasi pending">
                            <span class="calendar-month-dot"></span><span class="calendar-month-ind-count">{{ $meta['pending'] }}</span>
                        </span>
                        @endif
                        @if ($meta['approved'] > 0)
                        <span class="calendar-month-ind calendar-month-ind--approved" title="{{ $meta['approved'] }} reservasi disetujui">
                            <span class="calendar-month-dot"></span><span class="calendar-month-ind-count">{{ $meta['approved'] }}</span>
                        </span>
                        @endif
                    </span>
                    @if ($meta['total_rooms'] > 0)
                    <span class="calendar-month-free{{ $meta['free_rooms'] > 0 ? ' has-free' : '' }}"
                          title="{{ $meta['free_rooms'] }} dari {{ $meta['total_rooms'] }} ruangan tanpa agenda pada tanggal ini">{{ $meta['free_rooms'] }} kosong</span>
                    @endif
                    @endif
                </a>
                @endif
            @endforeach
        @endforeach
    </div>
</div>
