<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $query = Room::query()
            ->with(['building' => fn ($q) => $q->select('id', 'code', 'name')])
            ->withCount('facilities');

        $search = request('search');
        if ($search) {
            $query->search($search);
        }

        $buildingId = request('building');
        if ($buildingId) {
            $query->building($buildingId);
        }

        $type = request('type');
        if ($type) {
            $query->type($type);
        }

        $rooms = $query->orderBy('name')->paginate(10)->withQueryString();
        $buildings = Building::active()->orderBy('name')->get();

        return view('rooms.index', compact('rooms', 'buildings'));
    }

    public function create(): View
    {
        abort_if(! auth()->user()?->can('create', new Room), 403);

        $buildings = Building::active()->orderBy('name')->get();
        $facilities = Facility::active()->orderBy('name')->get();

        return view('rooms.create', compact('buildings', 'facilities'));
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        abort_if(! auth()->user()?->can('create', new Room), 403);
        $data = $request->validated();

        // Pre-check unique(code, building_id) to return validation errors cleanly
        $existing = Room::where('building_id', $data['building_id'])
            ->where('code', $data['code'])
            ->exists();
        if ($existing) {
            return back()
                ->withErrors(['code' => 'Kode ruangan sudah digunakan di gedung ini.'])
                ->withInput();
        }

        if ($request->hasFile('photo')) {
            $ext = $request->file('photo')->getClientOriginalExtension();
            $filename = bin2hex(random_bytes(16)).'.'.$ext;
            $data['photo'] = $filename;
            Storage::disk('public')->put("rooms/{$filename}", file_get_contents($request->file('photo')->getRealPath()));
        }

        $room = Room::create($data);
        $room->facilities()->sync($data['facility_ids'] ?? []);

        return redirect()->route('rooms.index')
            ->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function show(Room $room): View
    {
        $room->load([
            'building' => fn ($q) => $q->select('id', 'code', 'name', 'location'),
            'facilities',
        ]);

        return view('rooms.show', compact('room'));
    }

    public function edit(Room $room): View
    {
        abort_if(! auth()->user()?->can('update', $room), 403);
        $buildings = Building::active()->orderBy('name')->get();
        $facilities = Facility::active()->orderBy('name')->get();

        return view('rooms.edit', compact('room', 'buildings', 'facilities'));
    }

    public function update(UpdateRoomRequest $request, Room $room): RedirectResponse
    {
        abort_if(! auth()->user()?->can('update', $room), 403);
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            if ($room->photo) {
                Storage::disk('public')->delete("rooms/{$room->photo}");
            }

            $ext = $request->file('photo')->getClientOriginalExtension();
            $filename = bin2hex(random_bytes(16)).'.'.$ext;
            $data['photo'] = $filename;
            Storage::disk('public')->put("rooms/{$filename}", file_get_contents($request->file('photo')->getRealPath()));
        }

        $room->update($data);
        $room->facilities()->sync($data['facility_ids'] ?? []);

        return redirect()->route('rooms.index')
            ->with('success', 'Ruangan berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        abort_if(! auth()->user()?->can('delete', $room), 403);
        if ($room->photo) {
            Storage::disk('public')->delete("rooms/{$room->photo}");
        }

        $room->facilities()->detach();
        $room->delete();

        return redirect()->route('rooms.index')
            ->with('success', 'Ruangan berhasil dihapus.');
    }
}
