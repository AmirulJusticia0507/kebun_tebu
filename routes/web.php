<?php

use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\Admin\BlockController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportStatusController;
use App\Http\Controllers\VercelCronController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Landing page → redirect ke login jika belum auth, atau ke /map
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('map')
        : Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
});

// Kebijakan Privasi & Cookie
Route::get('/privacy-policy', function () {
    return Inertia::render('PrivacyPolicy', [
        'user' => Auth::user(),
    ]);
})->name('privacy.policy');

// Health check ringkas untuk monitoring eksternal (hanya status, tanpa detail).
Route::get('/healthz', [HealthCheckController::class, 'status'])
    ->middleware('throttle:60,1')
    ->name('health.status');

Route::get('/internal/cron/daily', VercelCronController::class)
    ->middleware('throttle:5,1')
    ->name('cron.daily');

// ─── Authenticated routes ─────────────────────────────────────────────────────
Route::middleware(['auth'])->group(function () {

    Route::get('/account/security', [AccountSecurityController::class, 'index'])
        ->middleware('password.confirm')
        ->name('account.security');

    // Peta monitoring (semua user)
    Route::get('/map', [MapController::class, 'index'])->name('map');

    // Dashboard statistik (admin-only & fallback name)
    Route::get('/dashboard', function () {
        if (Auth::user()?->role === 'admin') {
            return app(DashboardController::class)->index();
        }

        return redirect()->route('map');
    })->name('dashboard');
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->middleware('role:admin')->name('admin.dashboard');

    // Form laporan & offline sync (field_officer & admin)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:30,1')->name('reports.store');
    Route::post('/reports/sync', [ReportController::class, 'sync'])->middleware('throttle:30,1')->name('reports.sync');
    Route::get('/reports/export/geojson', [ReportController::class, 'exportGeoJson'])->middleware(['role:admin', 'throttle:10,1'])->name('reports.export.geojson');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->middleware(['role:admin', 'throttle:10,1'])->name('reports.export.csv');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');

    // Notification center
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/push/key', [PushSubscriptionController::class, 'key'])->name('push.key');
    Route::post('/push/subscriptions', [PushSubscriptionController::class, 'store'])->name('push.store');
    Route::delete('/push/subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.destroy');

    // Update status laporan (admin)
    Route::patch('/reports/{report}/status', [ReportStatusController::class, 'update'])->name('reports.status');

    // ─── Admin-only management routes ──────────────────────────────────────────
    Route::middleware('role:admin')->prefix('dashboard')->name('admin.')->group(function () {

        // Detail health check sistem (database, storage, disk, scheduler, queue)
        Route::get('/health', [HealthCheckController::class, 'show'])->name('health');

        // Manajemen Pengguna / Petugas
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Manajemen Kategori
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Manajemen Blok Kebun
        Route::get('/blocks', [BlockController::class, 'index'])->name('blocks.index');
        Route::post('/blocks', [BlockController::class, 'store'])->name('blocks.store');
        Route::put('/blocks/{block}', [BlockController::class, 'update'])->name('blocks.update');
        Route::delete('/blocks/{block}', [BlockController::class, 'destroy'])->name('blocks.destroy');
    });

    // GeoJSON endpoint (all authenticated)
    Route::get('/api/blocks/geojson', [BlockController::class, 'geojson'])->name('blocks.geojson');
});

require __DIR__.'/auth.php';
