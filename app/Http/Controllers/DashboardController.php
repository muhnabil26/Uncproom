<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Jumlah baris daftar persetujuan ruangan pada dashboard Dosen.
     */
    private const APPROVED_PER_PAGE = 12;

    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        return match ($user->role?->slug) {
            'admin' => $user->isLabOfficer()
                ? $this->labDashboard($user)
                : $this->adminDashboard($user),
            'dosen' => $this->dosenDashboard($user),
            'mahasiswa' => $this->mahasiswaDashboard($user),
            default => abort(403),
        };
    }

    private function adminDashboard(User $user): View
    {
        // Agregasi kondisional: 1 query menggantikan 6 count terpisah (1 scan vs 6 scan).
        // Jika nilai status baru ditambahkan pada kolom `reservations.status`,
        // kolom SUM(...) di bawah ini harus diperbarui mengikuti enum-nya.
        $agg = Reservation::selectRaw(
            "COUNT(*) AS total,
             COALESCE(SUM(status = 'pending'), 0) AS pending,
             COALESCE(SUM(status = 'approved'), 0) AS approved,
             COALESCE(SUM(status = 'rejected'), 0) AS rejected,
             COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
             COALESCE(SUM(status = 'expired'), 0) AS expired"
        )->first();

        $stats = [
            'total_buildings' => Building::count(),
            'total_rooms' => Room::count(),
            'total_users' => User::count(),
            'total_reservations' => (int) $agg->total,
            'pending_reservations' => (int) $agg->pending,
            'approved_reservations' => (int) $agg->approved,
            'rejected_reservations' => (int) $agg->rejected,
            'cancelled_reservations' => (int) $agg->cancelled,
            'expired_reservations' => (int) $agg->expired,
        ];

        $recentReservations = Reservation::with(['user', 'room.building'])
            ->latest()
            ->take(5)
            ->get();

        $roomUsage = Room::withCount(['reservations' => fn ($q) => $q->where('status', 'approved')])
            ->orderByDesc('reservations_count')
            ->take(5)
            ->get();

        $statusChart = [
            'labels' => ['Pending', 'Disetujui', 'Ditolak', 'Dibatalkan', 'Kedaluwarsa'],
            'data' => [
                $stats['pending_reservations'],
                $stats['approved_reservations'],
                $stats['rejected_reservations'],
                $stats['cancelled_reservations'],
                $stats['expired_reservations'],
            ],
        ];

        return view('dashboard.admin', compact('stats', 'recentReservations', 'roomUsage', 'statusChart'));
    }

    private function labDashboard(User $user): View
    {
        $assignedLabIds = $user->validAssignedLabs()->pluck('rooms.id');

        $stats = [
            'total_assigned_labs' => $assignedLabIds->count(),
            'total_reservations' => Reservation::whereIn('room_id', $assignedLabIds)->count(),
            'pending_reservations' => Reservation::whereIn('room_id', $assignedLabIds)->where('status', 'pending')->count(),
            'approved_reservations' => Reservation::whereIn('room_id', $assignedLabIds)->where('status', 'approved')->count(),
            'rejected_reservations' => Reservation::whereIn('room_id', $assignedLabIds)->where('status', 'rejected')->count(),
            'expired_reservations' => Reservation::whereIn('room_id', $assignedLabIds)->where('status', 'expired')->count(),
        ];

        $pendingApprovals = Reservation::whereIn('room_id', $assignedLabIds)
            ->where('status', 'pending')
            ->with(['user', 'room'])
            ->latest()
            ->take(5)
            ->get();

        $recentReservations = Reservation::whereIn('room_id', $assignedLabIds)
            ->with(['user', 'room'])
            ->latest()
            ->take(5)
            ->get();

        $assignedLabs = $user->validAssignedLabs()->with('building')->get();

        return view('dashboard.lab', compact('stats', 'pendingApprovals', 'recentReservations', 'assignedLabs'));
    }

    private function dosenDashboard(User $user): View
    {
        // Statistik pribadi per user (1 query) — tetap dipakai untuk kartu ringkasan
        // "reservasi saya" dan riwayat terbaru milik dosen yang sedang login.
        // Update kolom SUM(...) bila nilai status baru ditambahkan.
        $agg = Reservation::where('user_id', $user->id)->selectRaw(
            "COUNT(*) AS total,
             COALESCE(SUM(status = 'pending'), 0) AS pending,
             COALESCE(SUM(status = 'approved'), 0) AS approved,
             COALESCE(SUM(status = 'rejected'), 0) AS rejected,
             COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
             COALESCE(SUM(status = 'expired'), 0) AS expired"
        )->first();

        $stats = [
            'total_reservations' => (int) $agg->total,
            'pending_reservations' => (int) $agg->pending,
            'approved_reservations' => (int) $agg->approved,
            'rejected_reservations' => (int) $agg->rejected,
            'cancelled_reservations' => (int) $agg->cancelled,
            'expired_reservations' => (int) $agg->expired,
        ];

        // Riwayat reservasi pribadi terbaru.
        $recentReservations = Reservation::where('user_id', $user->id)
            ->with(['room.building'])
            ->latest()
            ->take(5)
            ->get();

        // Reservasi yang akan datang milik dosen yang sedang login.
        $upcomingPersonal = Reservation::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('reservation_date', '>=', now()->toDateString())
            ->count();

        // Daftar seluruh reservasi yang sudah disetujui Admin, lintas dosen dan
        // tanpa filter user_id (read-only). Filter yang tersedia: nama dosen,
        // gedung, dan tanggal — persis seperti yang tampil di form dashboard.
        // Validasi disamakan dengan halaman Persetujuan Ruangan agar parameter
        // tanggal/gedung yang tidak valid tidak menghasilkan query rusak.
        $validated = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date'],
            'building' => ['nullable', 'integer', 'exists:buildings,id'],
        ]);

        $filters = [
            'search' => trim((string) ($validated['search'] ?? '')),
            'date' => $validated['date'] ?? null,
            'building' => $validated['building'] ?? null,
        ];

        $approvedQuery = $this->approvedReservationsQuery($filters);
        $approvalStats = $this->approvedReservationsStats($approvedQuery);
        $approvedReservations = $approvedQuery->paginate(self::APPROVED_PER_PAGE)->withQueryString();
        $buildings = Building::query()->orderBy('name')->get(['id', 'name']);

        // Informasi waktu & tanggal hari ini untuk header sapaan.
        $now = now();
        $greetingHour = $now->hour;
        $greeting = match (true) {
            $greetingHour < 10 => 'Selamat Pagi',
            $greetingHour < 15 => 'Selamat Siang',
            $greetingHour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
        $todayFormatted = $now->isoFormat('dddd, D MMMM YYYY');

        return view('dashboard.dosen', compact(
            'stats', 'recentReservations',
            'approvedReservations', 'approvalStats', 'buildings',
            'upcomingPersonal', 'greeting', 'todayFormatted',
        ));
    }

    /**
     * Query reservasi approved lintas dosen.
     *
     * @param  array{search: string, date: string|null, building: string|null}  $filters
     * @return Builder<Reservation>
     */
    private function approvedReservationsQuery(array $filters): Builder
    {
        return Reservation::query()
            ->where('status', 'approved')
            ->with([
                'user' => fn ($query) => $query->select('id', 'name'),
                'room' => fn ($query) => $query->select('id', 'name', 'code', 'capacity', 'building_id'),
                'room.building' => fn ($query) => $query->select('id', 'name'),
            ])
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $query->whereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$filters['search']}%"));
            })
            ->when($filters['date'] !== null, fn (Builder $query) => $query->whereDate('reservation_date', $filters['date']))
            ->when($filters['building'] !== null, fn (Builder $query) => $query->whereHas(
                'room',
                fn (Builder $room) => $room->where('building_id', $filters['building'])
            ))
            ->orderByDesc('reservation_date')
            ->orderBy('start_time');
    }

    /**
     * Statistik mengikuti filter yang aktif (bukan hanya halaman yang sedang tampil).
     *
     * @param  Builder<Reservation>  $query
     * @return array{total_approved: int, unique_lecturers: int, unique_rooms: int}
     */
    private function approvedReservationsStats(Builder $query): array
    {
        return [
            'total_approved' => (clone $query)->reorder()->count(),
            'unique_lecturers' => (clone $query)->reorder()->distinct()->count('user_id'),
            'unique_rooms' => (clone $query)->reorder()->distinct()->count('room_id'),
        ];
    }

    private function mahasiswaDashboard(User $user): View
    {
        // Agregasi kondisional per user: 1 query menggantikan 6 count terpisah.
        // Update kolom SUM(...) bila nilai status baru ditambahkan.
        $agg = Reservation::where('user_id', $user->id)->selectRaw(
            "COUNT(*) AS total,
             COALESCE(SUM(status = 'pending'), 0) AS pending,
             COALESCE(SUM(status = 'approved'), 0) AS approved,
             COALESCE(SUM(status = 'rejected'), 0) AS rejected,
             COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
             COALESCE(SUM(status = 'expired'), 0) AS expired"
        )->first();

        $stats = [
            'total_reservations' => (int) $agg->total,
            'pending_reservations' => (int) $agg->pending,
            'approved_reservations' => (int) $agg->approved,
            'rejected_reservations' => (int) $agg->rejected,
            'cancelled_reservations' => (int) $agg->cancelled,
            'expired_reservations' => (int) $agg->expired,
        ];

        $recentReservations = Reservation::where('user_id', $user->id)
            ->with(['room.building', 'user:id,name'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.mahasiswa', compact('stats', 'recentReservations'));
    }
}
