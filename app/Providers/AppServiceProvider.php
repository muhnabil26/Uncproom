<?php

namespace App\Providers;

use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hitung statistik notifikasi belum-dibaca sekali per request, lalu share
        // ke semua layout terautentikasi. Layout memakai variabel ini sehingga
        // tabel notifications tidak lagi di-query dua kali per halaman.
        View::composer(['layouts.app', 'layouts.dashboard', 'layouts.dashboard-dosen'], function ($view): void {
            if (! auth()->check()) {
                return;
            }

            $user = auth()->user();

            $view->with([
                'sharedUnreadCount' => $user->unreadNotifications()->count(),
                'sharedRecentUnread' => $user->unreadNotifications()->take(5)->get(),
            ]);
        });

        // Data landing page dibaca langsung dari database agar statistik dan
        // kartu fasilitas tidak memakai angka hardcoded. Composer ini hanya
        // terpasang pada view welcome dan tidak mengubah route atau controller.
        View::composer('welcome', function ($view): void {
            $roomStats = Room::query()
                ->selectRaw(
                    'COUNT(*) AS total_rooms,
                    COALESCE(SUM(CASE WHEN type = ? THEN 1 ELSE 0 END), 0) AS laboratory_rooms,
                    COALESCE(SUM(CASE WHEN capacity >= ? THEN 1 ELSE 0 END), 0) AS large_rooms,
                    COALESCE(MAX(capacity), 0) AS max_capacity',
                    [Room::TYPE_LABORATORIUM, 60],
                )
                ->first();

            $totalRooms = (int) ($roomStats->total_rooms ?? 0);
            $laboratoryRooms = (int) ($roomStats->laboratory_rooms ?? 0);

            $view->with([
                'landingStats' => [
                    'buildings' => Building::count(),
                    'rooms' => $totalRooms,
                    'laboratories' => $laboratoryRooms,
                    'users' => User::count(),
                ],
                'landingFacilities' => [
                    'classrooms' => max(0, $totalRooms - $laboratoryRooms),
                    'laboratories' => $laboratoryRooms,
                    'largeRooms' => (int) ($roomStats->large_rooms ?? 0),
                    'maxCapacity' => (int) ($roomStats->max_capacity ?? 0),
                ],
            ]);
        });
    }
}
