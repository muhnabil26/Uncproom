<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFacilityRequest;
use App\Http\Requests\UpdateFacilityRequest;
use App\Models\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(): View
    {
        $query = Facility::query()->withCount('rooms');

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

        $facilities = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('facilities.index', compact('facilities'));
    }

    public function create(): View
    {
        abort_if(! auth()->user()?->can('create', new Facility), 403);

        return view('facilities.create');
    }

    public function store(StoreFacilityRequest $request): RedirectResponse
    {
        abort_if(! auth()->user()?->can('create', new Facility), 403);
        Facility::create($request->validated());

        return redirect()->route('facilities.index')
            ->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function edit(Facility $facility): View
    {
        abort_if(! auth()->user()?->can('update', $facility), 403);

        return view('facilities.edit', compact('facility'));
    }

    public function update(UpdateFacilityRequest $request, Facility $facility): RedirectResponse
    {
        abort_if(! auth()->user()?->can('update', $facility), 403);
        $facility->update($request->validated());

        return redirect()->route('facilities.index')
            ->with('success', 'Fasilitas berhasil diperbarui.');
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        abort_if(! auth()->user()?->can('delete', $facility), 403);
        $facility->rooms()->detach();
        $facility->delete();

        return redirect()->route('facilities.index')
            ->with('success', 'Fasilitas berhasil dihapus.');
    }
}
