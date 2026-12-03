<?php

namespace App\Providers;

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
    }
}
