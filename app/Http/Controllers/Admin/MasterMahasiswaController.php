<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ImportMasterMahasiswaRequest;
use App\Http\Requests\UpdateMasterMahasiswaStatusRequest;
use App\Imports\MasterMahasiswaImporter;
use App\Models\MasterMahasiswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MasterMahasiswaController
{
    /**
     * Defense-in-depth: data induk mahasiswa hanya boleh diakses admin global,
     * meskipun middleware route pernah terlewat.
     */
    private function authorizeGlobalAdmin(): void
    {
        abort_unless(Auth::user()?->isGlobalAdmin() ?? false, 403, 'Unauthorized action.');
    }

    public function index(Request $request): View
    {
        $this->authorizeGlobalAdmin();

        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $mahasiswa = MasterMahasiswa::query()
            ->search($search)
            ->status($status)
            ->orderBy('nim')
            ->paginate(25)
            ->withQueryString();

        $total = MasterMahasiswa::query()->count();
        $belumDiverifikasi = MasterMahasiswa::query()
            ->where('status_mahasiswa', MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI)
            ->count();
        $aktif = MasterMahasiswa::query()
            ->where('status_mahasiswa', MasterMahasiswa::STATUS_AKTIF)
            ->count();

        return view('admin.master-mahasiswa.index', compact(
            'mahasiswa',
            'total',
            'belumDiverifikasi',
            'aktif',
            'search',
            'status',
        ));
    }

    public function updateStatus(UpdateMasterMahasiswaStatusRequest $request, MasterMahasiswa $masterMahasiswa): RedirectResponse
    {
        $this->authorizeGlobalAdmin();

        $masterMahasiswa->update([
            'status_mahasiswa' => $request->validated('status_mahasiswa'),
        ]);

        return redirect()
            ->back()
            ->with('success', "Status NIM {$masterMahasiswa->nim} diperbarui menjadi {$masterMahasiswa->statusLabel()}.");
    }

    public function import(ImportMasterMahasiswaRequest $request, MasterMahasiswaImporter $importer): RedirectResponse
    {
        $this->authorizeGlobalAdmin();

        $file = $request->file('file');
        $path = $file->getRealPath();

        if ($path === false) {
            return redirect()
                ->route('admin.master-mahasiswa.index')
                ->with('error', 'Berkas CSV tidak dapat dibaca. Coba unggah ulang.');
        }

        try {
            $result = $importer->import($path);
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('admin.master-mahasiswa.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.master-mahasiswa.index')
            ->with('import_result', $result);
    }
}
