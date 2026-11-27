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
        $stats = [
            'total_buildings' => Building::count(),
            'total_rooms' => Room::count(),
            'total_users' => User::count(),
            'total_reservations' => Reservation::count(),
            'pending_reservations' => Reservation::where('status', 'pending')->count(),
            'approved_reservations' => Reservation::where('status', 'approved')->count(),
            'rejected_reservations' => Reservation::where('status', 'rejected')->count(),
            'cancelled_reservations' => Reservation::where('status', 'cancelled')->count(),
            'expired_reservations' => Reservation::where('status', 'expired')->count(),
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
        $stats = [
            'total_reservations' => Reservation::where('user_id', $user->id)->count(),
            'pending_reservations' => Reservation::where('user_id', $user->id)->where('status', 'pending')->count(),
            'approved_reservations' => Reservation::where('user_id', $user->id)->where('status', 'approved')->count(),
            'rejected_reservations' => Reservation::where('user_id', $user->id)->where('status', 'rejected')->count(),
            'cancelled_reservations' => Reservation::where('user_id', $user->id)->where('status', 'cancelled')->count(),
            'expired_reservations' => Reservation::where('user_id', $user->id)->where('status', 'expired')->count(),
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
        $stats = [
            'total_reservations' => Reservation::where('user_id', $user->id)->count(),
            'pending_reservations' => Reservation::where('user_id', $user->id)->where('status', 'pending')->count(),
            'approved_reservations' => Reservation::where('user_id', $user->id)->where('status', 'approved')->count(),
            'rejected_reservations' => Reservation::where('user_id', $user->id)->where('status', 'rejected')->count(),
            'cancelled_reservations' => Reservation::where('user_id', $user->id)->where('status', 'cancelled')->count(),
            'expired_reservations' => Reservation::where('user_id', $user->id)->where('status', 'expired')->count(),
        ];

        $recentReservations = Reservation::where('user_id', $user->id)
            ->with(['room.building'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.mahasiswa', compact('stats', 'recentReservations'));
    }
}
