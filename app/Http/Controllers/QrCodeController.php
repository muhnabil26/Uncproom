<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use BaconQrCode\Renderer\Color\RGB;
use BaconQrCode\Renderer\Image\PngImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Factory;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QrCodeController extends Controller
{
    /**
     * Tampilkan halaman QR Code reservasi (hanya untuk pengguna yang berhak).
     */
    public function show(Request $request, Reservation $reservation): View
    {
        // Authorization: hanya pemilik, admin, atau petugas lab terkait yang bisa melihat QR
        $user = $request->user();

        if ($user->id === $reservation->user_id ||
            $user->hasRole('admin') ||
            ($user->assignedLabs()->where('rooms.id', $reservation->room_id)->exists())) {

            return view('qr.show', compact('reservation'));
        }

        abort(403, 'Anda tidak memiliki akses ke QR Code ini.');
    }

    /**
     * Generate and serve QR Code as PNG image (for PDF/embedding).
     */
    public function generate(string $token)
    {
        $reservation = Reservation::where('verification_token', $token)
            ->where('status', 'approved')
            ->firstOrFail();

        $writer = new Writer;
        $qrContent = route('public.reservations.verify', $token);

        $renderer = new PngImageRenderer(
            new Factory(300, 0)
                ->setMargin(10)
                ->setBackcolor(new RGB(255, 255, 255))
                ->setFrontcolor(new RGB(0, 0, 0))
        );

        header('Content-Type: image/png');
        echo $writer->writeString($qrContent, $renderer);
    }

    /**
     * Download QR Code sebagai file PNG.
     */
    public function download(string $token, Request $request)
    {
        $reservation = Reservation::where('verification_token', $token)
            ->where('status', 'approved')
            ->firstOrFail();

        // Check authorization
        $user = $request->user();
        if ($user->id !== $reservation->user_id &&
            ! $user->hasRole('admin') &&
            ! $user->assignedLabs()->where('rooms.id', $reservation->room_id)->exists()) {
            abort(403, 'Anda tidak memiliki akses ke QR Code ini.');
        }

        $writer = new Writer;
        $qrContent = route('public.reservations.verify', $token);

        $imagePath = sys_get_temp_dir().'/qr_'.$token.'.png';
        file_put_contents($imagePath, $writer->writeString(
            $qrContent,
            new PngImageRenderer(
                new Factory(400)
                    ->setMargin(10)
            )
        ));

        return response()->download($imagePath, 'QR-'.$reservation->id.'.png')->deleteFileAfterSend();
    }
}
