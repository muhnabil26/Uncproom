<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\View\View;

class ReservationVerificationController extends Controller
{
    /**
     * Display public verification page for a reservation QR code.
     *
     * Halaman ini publik (tanpa autentikasi). Hanya data minimum yang
     * aman ditampilkan — tanpa PII pemohon, tanpa ID internal, dan
     * tanpa seluruh model reservasi.
     */
    public function show(string $token): View
    {
        // Satu token acak (bin2hex) hanya pernah dibangkitkan untuk satu
        // reservasi approved → token tidak bisa membuka reservasi lain.
        $reservation = Reservation::where('verification_token', $token)->first();

        if (! $reservation) {
            return view('public.reservation.verify', [
                'status' => 'not_found',
            ]);
        }

        // Batasi data yang bocor ke pengunjung publik.
        $publicData = [
            'room' => $reservation->room?->name ?? '-',
            'building' => $reservation->room?->building?->name ?? '-',
            'date' => $reservation->reservation_date?->format('d F Y') ?? '-',
            'start_time' => $reservation->start_time ?? '-',
            'end_time' => $reservation->end_time ?? '-',
        ];

        if ($reservation->status !== 'approved') {
            return view('public.reservation.verify', [
                'status' => 'invalid_status',
                'message' => 'Status saat ini: '.ucfirst($reservation->status).'.',
                'data' => $publicData,
            ]);
        }

        $tomorrow = $reservation->reservation_date->copy()->addDay();
        $today = now()->startOfDay();

        return view('public.reservation.verify', [
            'status' => 'valid',
            'data' => $publicData,
            'token' => $token,
            'timeState' => match (true) {
                $reservation->reservation_date->lt(now()->startOfDay()) => 'past',
                $reservation->reservation_date->between($today, $tomorrow) => 'soon',
                default => 'future',
            },
        ]);
    }
}
