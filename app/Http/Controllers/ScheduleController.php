<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScheduleRequest;
use App\Http\Requests\UpdateScheduleRequest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $query = Schedule::query()->with('room');

        $search = request('search');
        if ($search) {
            $query->search($search);
        }

        $roomId = request('room');
        if ($roomId) {
            $query->where('room_id', $roomId);
        }

        $day = request('day');
        if ($day) {
            $query->where('day', $day);
        }

        $status = request('filter');
        if ($status === 'aktif') {
            $query->active();
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        $schedules = $query->orderBy('effective_start_date')->paginate(15)->withQueryString();
        $rooms = Room::active()->orderBy('name')->get();
        $users = User::whereHas('role', fn ($q) => $q->where('slug', 'dosen'))->orderBy('name')->get();

        return view('schedules.index', compact('schedules', 'rooms', 'users'));
    }

    public function create(): View
    {
        abort_if(! auth()->user()?->can('create', new Schedule), 403);
        $rooms = $this->scheduledRooms(auth()->user());
        $users = User::whereHas('role', fn ($q) => $q->where('slug', 'dosen'))->orderBy('name')->get();

        return view('schedules.create', compact('rooms', 'users'));
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        abort_if(! auth()->user()?->can('create', new Schedule), 403);

        $data = $request->validated();
        $room = Room::findOrFail($data['room_id']);
        abort_unless(auth()->user()->canManageRoomId($room->id), 403);

        // Conflict check: time overlap on same day within active period
        $conflict = Schedule::where('room_id', $data['room_id'])
            ->where('day', $data['day'])
            ->where('is_active', true)
            ->where(function ($q) use ($data) {
                $q->where('effective_start_date', '<=', $data['effective_end_date'])
                    ->where('effective_end_date', '>=', $data['effective_start_date']);
            })
            ->whereRaw('? < end_time AND ? > start_time', [$data['start_time'], $data['end_time']])
            ->first();

        if ($conflict) {
            return back()
                ->withErrors(['time' => 'Jadwal bertabrakan dengan jadwal '.$conflict->subject_name.' di ruangan ini.'])
                ->withInput();
        }

        if ($this->reservationConflict($data)) {
            return back()
                ->withErrors(['time' => 'Jadwal bertabrakan dengan reservasi aktif di ruangan ini.'])
                ->withInput();
        }

        $schedule = Schedule::create($data);

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function show(Schedule $schedule): View
    {
        $schedule->load(['room.building', 'lecturer']);

        return view('schedules.show', compact('schedule'));
    }

    public function edit(Schedule $schedule): View
    {
        abort_if(! auth()->user()?->can('update', $schedule), 403);
        $rooms = $this->scheduledRooms(auth()->user());
        $users = User::whereHas('role', fn ($q) => $q->where('slug', 'dosen'))->orderBy('name')->get();

        return view('schedules.edit', compact('schedule', 'rooms', 'users'));
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        abort_if(! auth()->user()?->can('update', $schedule), 403);

        $data = $request->validated();
        abort_unless(auth()->user()->canManageRoomId($data['room_id']), 403);

        $conflict = Schedule::where('room_id', $data['room_id'])
            ->where('id', '!=', $schedule->id)
            ->where('day', $data['day'])
            ->where('is_active', true)
            ->where(function ($q) use ($data) {
                $q->where('effective_start_date', '<=', $data['effective_end_date'])
                    ->where('effective_end_date', '>=', $data['effective_start_date']);
            })
            ->whereRaw('? < end_time AND ? > start_time', [$data['start_time'], $data['end_time']])
            ->first();

        if ($conflict) {
            return back()
                ->withErrors(['time' => 'Jadwal bertabrakan dengan jadwal '.$conflict->subject_name.' di ruangan ini.'])
                ->withInput();
        }

        if ($this->reservationConflict($data)) {
            return back()
                ->withErrors(['time' => 'Jadwal bertabrakan dengan reservasi aktif di ruangan ini.'])
                ->withInput();
        }

        $schedule->update($data);

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        abort_if(! auth()->user()?->can('delete', $schedule), 403);
        $schedule->delete();

        return redirect()->route('schedules.index')
            ->with('success', 'Jadwal berhasil dihapus.');
    }

    /**
     * Whether the proposed recurring schedule overlaps an active
     * (pending/approved) reservation on the same room and weekday within
     * its effective period.
     *
     * @param  array<string, mixed>  $data  validated schedule payload
     */
    private function reservationConflict(array $data): bool
    {
        $dayMap = [
            1 => 'senin', 2 => 'selasa', 3 => 'rabu',
            4 => 'kamis', 5 => 'jumat', 6 => 'sabtu',
        ];

        $reservations = Reservation::where('room_id', $data['room_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->whereBetween('reservation_date', [$data['effective_start_date'], $data['effective_end_date']])
            ->get(['reservation_date', 'start_time', 'end_time']);

        foreach ($reservations as $reservation) {
            $day = $dayMap[Carbon::parse((string) $reservation->reservation_date)->dayOfWeekIso] ?? null;

            if ($day !== $data['day']) {
                continue;
            }

            $startsBeforeReservationEnds = $data['start_time'] < substr((string) $reservation->end_time, 0, 5);
            $endsAfterReservationStarts = $data['end_time'] > substr((string) $reservation->start_time, 0, 5);

            if ($startsBeforeReservationEnds && $endsAfterReservationStarts) {
                return true;
            }
        }

        return false;
    }

    private function scheduledRooms(User $user): Collection
    {
        return Room::active()
            ->when(
                $user->isLabOfficer(),
                fn ($query) => $query->whereIn('id', $user->assignedLabIds())
            )
            ->orderBy('name')
            ->get();
    }
}
