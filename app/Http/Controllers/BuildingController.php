<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBuildingRequest;
use App\Http\Requests\UpdateBuildingRequest;
use App\Models\Building;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BuildingController extends Controller
{
    public function index(): View
    {
        $query = Building::query()->withCount('rooms');

        $search = request('search');
        if ($search) {
            $query->search($search);
        }

        $status = request('filter');
        if ($status === 'aktif') {
            $query->active();
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        $buildings = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('buildings.index', compact('buildings'));
    }

    public function create(): View
    {
        abort_if(! auth()->user()?->can('create', new Building), 403);

        return view('buildings.create');
    }

    public function store(StoreBuildingRequest $request): RedirectResponse
    {
        abort_if(! auth()->user()?->can('create', new Building), 403);
        Building::create($request->validated());

        return redirect()->route('buildings.index')
            ->with('success', 'Gedung berhasil ditambahkan.');
    }

    public function show(Building $building): View
    {
        $building->load(['rooms' => function ($q) {
            $q->with('facilities')->orderBy('name');
        }]);

        return view('buildings.show', compact('building'));
    }

    public function edit(Building $building): View
    {
        abort_if(! auth()->user()?->can('update', $building), 403);

        return view('buildings.edit', compact('building'));
    }

    public function update(UpdateBuildingRequest $request, Building $building): RedirectResponse
    {
        abort_if(! auth()->user()?->can('update', $building), 403);
        $building->update($request->validated());

        return redirect()->route('buildings.index')
            ->with('success', 'Gedung berhasil diperbarui.');
    }

    public function destroy(Building $building): RedirectResponse
    {
        abort_if(! auth()->user()?->can('delete', $building), 403);
        if ($building->rooms()->exists()) {
            return back()
                ->withInput()
                ->withErrors(['destroy' => 'Gedung tidak dapat dihapus karena masih memiliki ruangan.']);
        }

        $building->delete();

        return redirect()->route('buildings.index')
            ->with('success', 'Gedung berhasil dihapus.');
    }
}
