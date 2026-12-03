<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Daftar persetujuan ruangan untuk dosen.
 *
 * Halaman ini bersifat lintas dosen namun READ-ONLY: hanya reservasi berstatus
 * `approved` yang ditampilkan, dan hanya kolom yang aman untuk dilihat publik
 * kampus (nama dosen, ruangan, gedung, jadwal, tujuan, status). Data pribadi
 * pemohon (email, telepon, NIDN, NIM) sengaja tidak di-query maupun ditampilkan.
 */
class DosenRoomApprovalController extends Controller
{
    /**
     * Jumlah baris per halaman.
     */
    private const PER_PAGE = 12;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date'],
            'building' => ['nullable', 'integer', 'exists:buildings,id'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $date = $filters['date'] ?? null;
        $buildingId = $filters['building'] ?? null;

        $reservations = $this->approvedQuery()
            ->when($search !== '', function (Builder $query) use ($search): void {
                // Pencarian nama dosen: mendukung nama lengkap maupun sebagian.
                $query->whereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"));
            })
            ->when($date !== null, fn (Builder $query) => $query->whereDate('reservation_date', $date))
            ->when($buildingId !== null, fn (Builder $query) => $query->whereHas(
                'room',
                fn (Builder $room) => $room->where('building_id', $buildingId)
            ))
            ->orderByDesc('reservation_date')
            ->orderBy('start_time')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $buildings = Building::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('dosen.room-approvals.index', compact('reservations', 'buildings', 'search', 'date', 'buildingId'));
    }

    public function show(Reservation $reservation): View
    {
        $reservation = $this->approvedQuery()
            ->whereKey($reservation->getKey())
            ->firstOrFail();

        return view('dosen.room-approvals.show', compact('reservation'));
    }

    /**
     * Basis query: reservasi yang sudah disetujui Admin, dengan relasi minimal.
     *
     * @return Builder<Reservation>
     */
    private function approvedQuery(): Builder
    {
        return Reservation::query()
            ->where('status', 'approved')
            ->with([
                'user' => fn ($query) => $query->select('id', 'name'),
                'room' => fn ($query) => $query->select('id', 'name', 'code', 'capacity', 'building_id'),
                'room.building' => fn ($query) => $query->select('id', 'name'),
            ]);
    }
}
