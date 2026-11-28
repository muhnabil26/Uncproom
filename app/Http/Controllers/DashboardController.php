<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        return match ($user->role?->slug) {
            'admin' => $this->adminDashboard($user),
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
        $assignedLabIds = $user->assignedLabs()->pluck('rooms.id');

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

        $assignedLabs = $user->assignedLabs()->with('building')->get();

        return view('dashboard.lab', compact('stats', 'pendingApprovals', 'recentReservations', 'assignedLabs'));
    }

    private function dosenDashboard(User $user): View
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
            ->with(['room.building'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.dosen', compact('stats', 'recentReservations'));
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
            ->with(['room.building'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.mahasiswa', compact('stats', 'recentReservations'));
    }
}
