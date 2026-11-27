@php
$days = ['senin','selasa','rabu','kamis','jumat','sabtu'];
$dayIndexMap = ['senin'=>0,'selasa'=>1,'rabu'=>2,'kamis'=>3,'jumat'=>4,'sabtu'=>5];
@endphp
<div class="uncp-card overflow-hidden">
    <table class="calendar-week-table uncp-table w-full">
        <thead>
            <tr>
                <th class="w-40 border-r-2 border-[#E0E9E2]">Ruangan</th>
                @foreach ($days as $d)
                <th class="text-center py-3 px-2 font-semibold text-xs uppercase tracking-wider text-[#8FA898]">
                    {{ ucfirst($d) }}
                </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rooms as $room)
            <tr>
                <td class="font-medium text-[#102B22] align-top sticky left-0 bg-[#FFFFFF] z-10 py-3 px-4 border-r-2 border-[#E0E9E2]">
                    {{ $room->name }}
                    <span class="text-xs text-[#8FA898] block mt-0.5">{{ $room->capacity }} org</span>
                </td>
                @foreach ($days as $d)
                @php
                    $daySchedules = $schedules->filter(fn($s) => $s->day === $d && $s->room_id === $room->id);
                    $dayReservations = $reservations->filter(fn($r) => \Carbon\Carbon::parse($r->reservation_date)->isoFormat('dddd') === ucfirst($d) && $r->room_id === $room->id);
                @endphp
                <td class="py-2 px-2 align-top min-h-[80px]">
                    @foreach ($daySchedules as $sched)
                    <div class="calendar-week-event calendar-week-event--schedule mb-1"
                         title="{{ $sched->subject_name }} ({{ $sched->start_time }}–{{ $sched->end_time }})">
                        {{ $sched->start_time }} {{ Str::limit($sched->subject_name, 12) }}
                    </div>
                    @endforeach
                    @foreach ($dayReservations as $res)
                    @php
                        $resColor     = $res->status === 'approved' ? 'reservation-approved' : 'reservation-pending';
                        $resLabel     = $res->status === 'approved' ? '✓' : '◷';
                    @endphp
                    <div class="calendar-week-event calendar-week-event--{{ $resColor }} mb-1"
                         title="{{ $res->purpose }} ({{ $res->start_time }}–{{ $res->end_time }}) · {{ $res->participant_count }} org">
                        {!! $resLabel !!} {{ $res->start_time }} {{ Str::limit($res->purpose, 10) }}
                    </div>
                    @endforeach
                </td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</div>