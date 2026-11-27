<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScheduleRequest;
use App\Http\Requests\UpdateScheduleRequest;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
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
        $rooms = Room::active()->orderBy('name')->get();
        $users = User::whereHas('role', fn ($q) => $q->where('slug', 'dosen'))->orderBy('name')->get();

        return view('schedules.create', compact('rooms', 'users'));
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        abort_if(! auth()->user()?->can('create', new Schedule), 403);

        $data = $request->validated();
        $room = Room::findOrFail($data['room_id']);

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
        $rooms = Room::active()->orderBy('name')->get();
        $users = User::whereHas('role', fn ($q) => $q->where('slug', 'dosen'))->orderBy('name')->get();

        return view('schedules.edit', compact('schedule', 'rooms', 'users'));
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        abort_if(! auth()->user()?->can('update', $schedule), 403);

        $data = $request->validated();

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
}
