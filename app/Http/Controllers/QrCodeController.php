<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\User;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QrCodeController extends Controller
{
    /**
     * Tampilkan halaman QR Code reservasi (hanya untuk pengguna yang berhak).
     */
    public function show(Request $request, Reservation $reservation): View
    {
        $this->authorizeQrAccess($request->user(), $reservation);

        $qrCode = null;

        if ($reservation->status === 'approved' && $reservation->verification_token) {
            $content = route('public.reservations.verify', $reservation->verification_token);
            $qrCode = 'data:image/png;base64,'.base64_encode($this->renderQrPng($content, 300));
        }

        return view('qr.show', compact('reservation', 'qrCode'));
    }

    /**
     * Generate and serve QR Code as PNG image (for PDF/embedding).
     */
    public function generate(Request $request, string $token): Response
    {
        $reservation = Reservation::where('verification_token', $token)
            ->where('status', 'approved')
            ->firstOrFail();

        $this->authorizeQrAccess($request->user(), $reservation);

        $qrContent = route('public.reservations.verify', $token);

        return response($this->renderQrPng($qrContent, 300), 200, [
            'Content-Type' => 'image/png',
        ]);
    }

    /**
     * Download QR Code sebagai file PNG.
     */
    public function download(string $token, Request $request)
    {
        $reservation = Reservation::where('verification_token', $token)
            ->where('status', 'approved')
            ->firstOrFail();

        $this->authorizeQrAccess($request->user(), $reservation);

        $qrContent = route('public.reservations.verify', $token);

        $imagePath = sys_get_temp_dir().'/qr_'.$token.'.png';
        file_put_contents($imagePath, $this->renderQrPng($qrContent, 400));

        return response()->download($imagePath, 'QR-'.$reservation->id.'.png')->deleteFileAfterSend();
    }

    /**
     * Render QR PNG via bacon-qr-code v3 (GDLibRenderer + Writer(renderer)).
     */
    private function renderQrPng(string $content, int $size): string
    {
        $renderer = new GDLibRenderer(
            $size,
            10,
            'png',
            9,
            Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 0, 0))
        );

        return (new Writer($renderer))->writeString($content);
    }

    /**
     * QR hanya boleh diakses pemilik reservasi, admin global, atau petugas lab
     * yang ditugaskan pada ruangan reservasi tersebut.
     */
    private function authorizeQrAccess(?User $user, Reservation $reservation): void
    {
        if ($user === null) {
            abort(401);
        }

        if ($user->id === $reservation->user_id ||
            $user->canProcessReservationForRoom($reservation->room_id)) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke QR Code ini.');
    }
}
