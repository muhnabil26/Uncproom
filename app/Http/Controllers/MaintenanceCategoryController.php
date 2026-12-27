<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MaintenanceCategoryController extends Controller
{
    /**
     * Defense-in-depth: kategori hanya boleh dikelola admin global,
     * bahkan jika middleware route pernah dilewatkan.
     */
    private function authorizeGlobalAdmin(): void
    {
        abort_unless(Auth::user()?->isGlobalAdmin() ?? false, 403, 'Unauthorized action.');
    }

    public function index(): View
    {
        $this->authorizeGlobalAdmin();

        $categories = MaintenanceCategory::orderBy('name')->paginate(15);

        return view('maintenance-categories.index', compact('categories'));
    }

    public function create(): View
    {
        $this->authorizeGlobalAdmin();

        return view('maintenance-categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeGlobalAdmin();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $slug = \Str::slug($request->name);
        $count = 1;
        while (MaintenanceCategory::where('slug', $slug.($count > 1 ? "-{$count}" : ''))->exists()) {
            $count++;
        }

        MaintenanceCategory::create([
            'name' => $request->name,
            'slug' => $slug.($count > 1 ? "-{$count}" : ''),
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('maintenance-categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(MaintenanceCategory $maintenance_category): View
    {
        $this->authorizeGlobalAdmin();

        return view('maintenance-categories.edit', compact('maintenance_category'));
    }

    public function update(Request $request, MaintenanceCategory $maintenance_category): RedirectResponse
    {
        $this->authorizeGlobalAdmin();

        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:maintenance_categories,name,'.$maintenance_category->id],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $maintenance_category->update([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('maintenance-categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(MaintenanceCategory $maintenance_category): RedirectResponse
    {
        $this->authorizeGlobalAdmin();

        $maintenance_category->delete();

        return redirect()->route('maintenance-categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
