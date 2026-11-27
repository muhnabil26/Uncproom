<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Models\ReservationLog;
use App\Notifications\ReservationNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:expire-pending';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memproses otomatis reservasi pending yang telah melewati batas waktu (expire_at) menjadi expired';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = Carbon::now();
        $this->info("Memeriksa reservasi pending yang kedaluwarsa pada: {$now->toDateTimeString()}");

        // Ambil candidate id reservasi berstatus pending yang expire_at <= now
        $candidateIds = Reservation::query()
            ->where('status', 'pending')
            ->whereNotNull('expire_at')
            ->where('expire_at', '<=', $now)
            ->pluck('id');

        if ($candidateIds->isEmpty()) {
            $this->info('Tidak ada reservasi pending yang kedaluwarsa.');

            return self::SUCCESS;
        }

        $expiredCount = 0;

        foreach ($candidateIds as $id) {
            DB::transaction(function () use ($id, &$expiredCount) {
                // Kunci baris untuk mencegah race condition (idempotent & aman terhadap concurrency)
                $reservation = Reservation::with(['room', 'user'])
                    ->where('id', $id)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();

                // Jika status sudah berubah atau bukan pending, abaikan
                if (! $reservation) {
                    return;
                }

                // Verifikasi expire_at benar-benar sudah lewat
                if (! $reservation->expire_at || $reservation->expire_at->isFuture()) {
                    return;
                }

                $before = $reservation->toArray();
                $reservation->status = 'expired';
                $reservation->save();

                ReservationLog::create([
                    'reservation_id' => $reservation->id,
                    'actor_id' => null,
                    'action' => 'expired',
                    'status_before' => 'pending',
                    'status_after' => 'expired',
                    'snapshot_before' => $before,
                    'snapshot_after' => $reservation->fresh()->toArray(),
                    'note' => 'Reservasi kedaluwarsa otomatis oleh sistem karena melewati batas waktu (expire_at).',
                ]);

                $expiredCount++;

                $notifiableUser = $reservation->user;
                $expiredReservation = $reservation;

                DB::afterCommit(function () use ($expiredReservation, $notifiableUser) {
                    if ($notifiableUser && $expiredReservation) {
                        $notifiableUser->notify(new ReservationNotification(
                            reservation: $expiredReservation,
                            actionType: 'expired',
                            title: 'Reservasi Kedaluwarsa',
                            message: "Pengajuan reservasi ruangan {$expiredReservation->room?->name} pada {$expiredReservation->reservation_date?->format('d M Y')} telah kedaluwarsa.",
                            actorName: 'Sistem'
                        ));
                    }
                });
            });
        }

        $this->info("Selesai memproses. Sebanyak {$expiredCount} reservasi telah diubah menjadi kedaluwarsa.");

        return self::SUCCESS;
    }
}
