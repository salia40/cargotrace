<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');

    Route::get('/tracking', [OperationsController::class, 'tracking'])->name('tracking.index');
    Route::get('/exceptions', [OperationsController::class, 'exceptions'])->name('exceptions.index');
    Route::get('/news/search', [NewsController::class, 'search'])->name('news.search')->middleware('throttle:20,1');
    Route::get('/notifications', [OperationsController::class, 'notifications'])->name('notifications.index');
    Route::post('/notifications/read', [OperationsController::class, 'markNotificationsRead'])->name('notifications.read');

    Route::middleware('role:admin,operator')->group(function () {
        // Staff only: reports and master data (customers must not see these)
        Route::get('/carriers', [OperationsController::class, 'carriers'])->name('carriers.index');
        Route::get('/locations', [OperationsController::class, 'locations'])->name('locations.index');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTrackingEvent'])->name('shipments.tracking.store');
        Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'reportException'])->name('shipments.exceptions.store');
        Route::patch('/exceptions/{exception}', [ShipmentController::class, 'resolveException'])->name('exceptions.update');

        Route::post('/carriers', [OperationsController::class, 'storeCarrier'])->name('carriers.store');
        Route::post('/locations', [OperationsController::class, 'storeLocation'])->name('locations.store');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [OperationsController::class, 'users'])->name('users.index');
        Route::patch('/users/{user}/role', [OperationsController::class, 'updateUserRole'])->name('users.role');
        Route::get('/audit-logs', [OperationsController::class, 'auditLogs'])->name('audit-logs.index');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';