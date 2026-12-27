<div class="uncp-card p-6">
    {{-- Header --}}
    <div class="flex items-start justify-between mb-5 pb-4 border-b border-[rgba(226,232,240,0.85)]">
        <div>
            <h3 class="text-base font-bold text-[#102B22] leading-tight">
                {{ \Carbon\Carbon::parse($date)->isoFormat('dddd, D MMMM Y') }}
            </h3>
            @if ($holiday)
            <div class="flex items-center gap-1.5 mt-1">
                <span class="w-2 h-2 rounded-full bg-red-400/70"></span>
                <span class="text-xs text-red-500 font-medium">{{ $holiday->name }}</span>
            </div>
            @else
            <p class="text-xs text-[#8FA898] mt-1">
                @php
                    $dow = \Carbon\Carbon::parse($date)->format('N');
                    echo match($dow) { '6','7' => 'Hari akhir pekan', default => 'Hari kerja' };
                @endphp
            </p>
            @endif
        </div>
        <a href="{{ request()->fullUrlWithQuery(['view' => 'week']) }}"
           class="shrink-0 flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg border border-[rgba(226,232,240,0.9)] text-[#8FA898] hover:text-[#102B22] hover:border-[#087A43]/40 hover:bg-[#FFFFFF] transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Lihat Minggu Ini
        </a>
    </div>

    {{-- Room Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach ($rooms as $room)
        @php
            $mappedDay = match(\Carbon\Carbon::parse($date)->isoFormat('dddd')) {
                'Senin' => 'senin', 'Selasa' => 'selasa', 'Rabu' => 'rabu',
                'Kamis' => 'kamis', 'Jumat' => 'jumat', 'Sabtu' => 'sabtu', default => null,
            };
            $roomSchedules = $schedules->where('room_id', $room->id)->where('day', $mappedDay);
            $roomReservations = $reservations->where('room_id', $room->id);
        @endphp

        <div class="calendar-day-room-card flex flex-col">
            {{-- Room Header --}}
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
                <a href="{{ route('rooms.show', $room) }}"
                   class="shrink-0 ml-2 p-1.5 rounded-md text-[#8FA898] hover:text-[#087A43] hover:bg-[rgba(99,102,241,0.10)] transition-colors"
                   title="Lihat detail ruangan">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0"/></svg>
                </a>
            </div>

            {{-- Events --}}
            @if ($roomSchedules->isEmpty() && $roomReservations->isEmpty())
            <div class="flex items-center gap-2 py-2.5 px-3 rounded-lg bg-green-500/5 border border-green-500/10">
                <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse"></span>
                <span class="calendar-day-empty-badge">Kosong</span>
            </div>
            @else
            <div class="space-y-2">
                @foreach ($roomSchedules as $sched)
                <div class="calendar-event-block calendar-event-block--schedule">
                    <div class="calendar-event-block__title">{{ $sched->subject_name }}</div>
                    <div class="calendar-event-block__time">{{ $sched->start_time }} – {{ $sched->end_time }}</div>
                    @if ($sched->lecturer_name)
                    <div class="calendar-event-block__meta">{{ $sched->lecturer_name }}</div>
                    @endif
                </div>
                @endforeach
                @foreach ($roomReservations as $res)
                @php $rc = $res->status === 'approved' ? 'reservation-approved' : 'reservation-pending'; @endphp
                <div class="calendar-event-block calendar-event-block--{{ $rc }}">
                    <div class="calendar-event-block__title">{{ $res->purpose }}</div>
                    <div class="calendar-event-block__time">{{ $res->start_time }} – {{ $res->end_time }} · {{ $res->participant_count }} org</div>
                    @if ($res->user)
                    <div class="calendar-event-block__meta">{{ $res->user->name }}</div>
                    @endif
                </div>
                @endforeach
            </div>
            @endif

            @if ($showQuickReserve ?? false)
            <div class="mt-auto pt-3 border-t border-[#E0E9E2]">
                @include('calendar.partials.quick-reserve-button', [
                    'room' => $room,
                    'date' => $quickReserveDay['date'] ?? null,
                    'enabled' => $quickReserveDay['enabled'] ?? false,
                    'disabledReason' => $quickReserveDay['disabled_reason'] ?? null,
                    'showDateCaption' => $showDateCaption ?? false,
                ])
            </div>
            @endif
        </div>
        @endforeach
    </div>

    {{-- Empty state --}}
    @if ($rooms->isEmpty())
    <div class="text-center py-12 text-[#8FA898]">
        <svg class="w-10 h-10 mx-auto mb-2 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
        <p class="text-sm">Tidak ada ruangan aktif pada filter yang dipilih.</p>
    </div>
    @endif
</div>