<?php

use App\Http\Controllers\Admin\MasterMahasiswaController;
use App\Http\Controllers\Admin\StudentVerificationController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\StudentRegistrationController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenRoomApprovalController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\MaintenanceCategoryController;
use App\Http\Controllers\MaintenanceReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PwaInstallController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReservationVerificationController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ── Public auth routes ────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

// ── Student registration (public) ─────────────────────────────────────
Route::get('/auth/register', [StudentRegistrationController::class, 'create'])
    ->name('auth.register');
Route::post('/auth/register', [StudentRegistrationController::class, 'store'])
    ->name('auth.register.store');

Route::get('/auth/registration/pending', function () {
    return view('auth.registration-pending');
})->name('auth.registration.pending');

Route::get('/auth/registration/rejected', function () {
    return view('auth.registration-rejected');
})->name('auth.registration.rejected');

// ── Authenticated routes ──────────────────────────────────────────────
Route::middleware(['auth', 'ensure.student.verified', 'must.change.password'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Buildings - read for any authenticated user; mutations global admin only
    // (Stage 2 read-access correction)
    Route::prefix('buildings')->name('buildings.')->group(function () {
        Route::get('/', [BuildingController::class, 'index'])->name('index');
        Route::middleware(['role:admin', 'global.admin'])->group(function () {
            Route::get('/create', [BuildingController::class, 'create'])->name('create');
            Route::post('/', [BuildingController::class, 'store'])->name('store');
        });
        Route::get('/{building}', [BuildingController::class, 'show'])->name('show');
        Route::middleware(['role:admin', 'global.admin'])->group(function () {
            Route::get('/{building}/edit', [BuildingController::class, 'edit'])->name('edit');
            Route::put('/{building}', [BuildingController::class, 'update'])->name('update');
            Route::delete('/{building}', [BuildingController::class, 'destroy'])->name('destroy');
        });
    });

    // Rooms - read for any authenticated user; create/delete global admin
    // only; update via RoomPolicy (global admin, or lab officer on assigned labs)
    Route::prefix('rooms')->name('rooms.')->group(function () {
        Route::get('/', [RoomController::class, 'index'])->name('index');
        Route::middleware(['role:admin', 'global.admin'])->group(function () {
            Route::get('/create', [RoomController::class, 'create'])->name('create');
            Route::post('/', [RoomController::class, 'store'])->name('store');
        });
        Route::get('/{room}', [RoomController::class, 'show'])->name('show');
        Route::middleware('role:admin')->group(function () {
            Route::get('/{room}/edit', [RoomController::class, 'edit'])->name('edit');
            Route::put('/{room}', [RoomController::class, 'update'])->name('update');
        });
        Route::middleware(['role:admin', 'global.admin'])->group(function () {
            Route::delete('/{room}', [RoomController::class, 'destroy'])->name('destroy');
        });
    });

    // Facilities - read for any authenticated user; mutations global admin only
    // (Stage 2 read-access correction). No facilities.show route exists.
    Route::prefix('facilities')->name('facilities.')->group(function () {
        Route::get('/', [FacilityController::class, 'index'])->name('index');
        Route::middleware(['role:admin', 'global.admin'])->group(function () {
            Route::get('/create', [FacilityController::class, 'create'])->name('create');
            Route::post('/', [FacilityController::class, 'store'])->name('store');
            Route::get('/{facility}/edit', [FacilityController::class, 'edit'])->name('edit');
            Route::put('/{facility}', [FacilityController::class, 'update'])->name('update');
            Route::delete('/{facility}', [FacilityController::class, 'destroy'])->name('destroy');
        });
    });

    // Schedules
    Route::prefix('schedules')->name('schedules.')->group(function () {
        Route::get('/', [ScheduleController::class, 'index'])->name('index');
        Route::middleware('role:admin')->group(function () {
            Route::get('/create', [ScheduleController::class, 'create'])->name('create');
            Route::post('/', [ScheduleController::class, 'store'])->name('store');
        });
        Route::get('/{schedule}', [ScheduleController::class, 'show'])->name('show');
        Route::middleware('role:admin')->group(function () {
            Route::get('/{schedule}/edit', [ScheduleController::class, 'edit'])->name('edit');
            Route::put('/{schedule}', [ScheduleController::class, 'update'])->name('update');
            Route::delete('/{schedule}', [ScheduleController::class, 'destroy'])->name('destroy');
        });
    });

    // Reservations
    Route::prefix('reservations')->name('reservations.')->group(function () {
        Route::get('/', [ReservationController::class, 'index'])->name('index');
        Route::get('/create', [ReservationController::class, 'create'])->name('create');
        Route::post('/', [ReservationController::class, 'store'])->name('store');
        Route::get('/room-lecturers', [ReservationController::class, 'roomLecturers'])->name('room-lecturers');
        Route::get('/{reservation}', [ReservationController::class, 'show'])->name('show');
        Route::put('/{reservation}', [ReservationController::class, 'update'])->name('update');
        Route::middleware('role:admin')->group(function () {
            Route::get('/{reservation}/edit', [ReservationController::class, 'edit'])->name('edit');
            Route::delete('/{reservation}', [ReservationController::class, 'destroy'])->name('destroy');
        });
    });

    // Dosen: daftar persetujuan ruangan (read-only, lintas dosen)
    Route::prefix('dosen/persetujuan-ruangan')
        ->name('dosen.room-approvals.')
        ->middleware('role:dosen')
        ->group(function () {
            Route::get('/', [DosenRoomApprovalController::class, 'index'])->name('index');
            Route::get('/{reservation}', [DosenRoomApprovalController::class, 'show'])->name('show');
        });

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('markAllAsRead');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('markAsRead');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unreadCount');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportsController::class, 'index'])->name('index');
        Route::get('/pdf', [ReportsController::class, 'pdf'])->name('pdf');
        Route::get('/excel', [ReportsController::class, 'excel'])->name('excel');
    });

    // QR Code
    Route::prefix('qr')->name('qr.')->group(function () {
        // generate/{token} harus sebelum {reservation} agar token tidak
        // tertangkap sebagai model binding reservasi.
        Route::get('/generate/{token}', [QrCodeController::class, 'generate'])->name('generate');
        Route::get('/{reservation}', [QrCodeController::class, 'show'])->name('show');
        Route::get('/{reservation}/download', [QrCodeController::class, 'download'])->name('download');
    });

    // Calendar
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');

    // Maintenance Reports
    Route::prefix('maintenance-reports')->name('maintenance-reports.')->group(function () {
        Route::get('/', [MaintenanceReportController::class, 'index'])->name('index');
        Route::get('/create', [MaintenanceReportController::class, 'create'])->name('create');
        Route::post('/', [MaintenanceReportController::class, 'store'])->name('store');
        Route::get('/{maintenance_report}', [MaintenanceReportController::class, 'show'])->name('show');
        Route::get('/{maintenance_report}/attachments/{attachment}', [MaintenanceReportController::class, 'downloadAttachment'])->name('attachments.show');
        Route::put('/{maintenance_report}', [MaintenanceReportController::class, 'update'])->name('update');
        Route::delete('/{maintenance_report}', [MaintenanceReportController::class, 'destroy'])->name('destroy');
    });

    // Maintenance Categories (global admin only)
    Route::prefix('maintenance-categories')->name('maintenance-categories.')->middleware(['role:admin', 'global.admin'])->group(function () {
        Route::get('/', [MaintenanceCategoryController::class, 'index'])->name('index');
        Route::get('/create', [MaintenanceCategoryController::class, 'create'])->name('create');
        Route::post('/', [MaintenanceCategoryController::class, 'store'])->name('store');
        Route::get('/{maintenance_category}/edit', [MaintenanceCategoryController::class, 'edit'])->name('edit');
        Route::put('/{maintenance_category}', [MaintenanceCategoryController::class, 'update'])->name('update');
        Route::delete('/{maintenance_category}', [MaintenanceCategoryController::class, 'destroy'])->name('destroy');
    });

    // Admin master mahasiswa (NIM) management — global admin only
    Route::prefix('admin/master-mahasiswa')->name('admin.master-mahasiswa.')->middleware(['role:admin', 'global.admin'])->group(function () {
        Route::get('/', [MasterMahasiswaController::class, 'index'])->name('index');
        Route::post('/import', [MasterMahasiswaController::class, 'import'])->name('import');
        Route::put('/{masterMahasiswa}/status', [MasterMahasiswaController::class, 'updateStatus'])->name('update-status');
    });

    // Admin student verification management — global admin only
    Route::prefix('admin')->name('admin.')->middleware(['role:admin', 'global.admin'])->group(function () {
        Route::get('/student-verifications', [StudentVerificationController::class, 'index'])
            ->name('student-verifications.index');
        Route::post('/student-verifications/{user}/approve', [StudentVerificationController::class, 'approve'])
            ->name('student-verifications.approve');
        Route::post('/student-verifications/{user}/reject', [StudentVerificationController::class, 'reject'])
            ->name('student-verifications.reject');
    });
});

// ── Password change (behind auth + must-change-password middleware) ───
Route::middleware(['auth', 'must.change.password'])->group(function () {
    Route::get('/auth/change-password', [ChangePasswordController::class, 'edit'])
        ->name('auth.change-password.edit');
    Route::post('/auth/change-password', [ChangePasswordController::class, 'update'])
        ->name('auth.change-password.update');
});

// ── Public PWA endpoints ──────────────────────────────────────────────
Route::get('/pwa/install', [PwaInstallController::class, 'installInfo'])->name('pwa.install');
Route::get('/manifest.json', [PwaInstallController::class, 'manifest'])->name('pwa.manifest');
Route::get('/offline', fn () => view('offline'))->name('offline');
Route::get('/js/service-worker.js', function () {
    $content = file_get_contents(resource_path('js/service-worker.js'));

    // Script berada di /js/, tetapi registrasi memakai scope /. Header ini
    // mengizinkan scope yang lebih luas dari direktori script (spesifikasi
    // Service Workers) — tanpa header, browser menolak registrasi.
    return response($content, 200, [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/',
    ]);
});

// ── Public verification route ─────────────────────────────────────────
Route::get('/verify/{verification_token}', [ReservationVerificationController::class, 'show'])
    ->name('public.reservations.verify');
