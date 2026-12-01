<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EtaController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\GeocodeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScenarioController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentWeatherController;
use App\Http\Controllers\TrackingEventController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'throttle:web'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('map', [MapController::class, 'index'])->name('map.index');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('shipments/{shipment}/weather', ShipmentWeatherController::class)->middleware('throttle:external')->name('shipments.weather');
    Route::get('locations/geocode', GeocodeController::class)->middleware('throttle:external')->name('locations.geocode');

    Route::resource('shipments', ShipmentController::class);
    Route::post('shipments/{shipment}/tracking', [TrackingEventController::class, 'store'])->name('shipments.tracking.store');
    Route::patch('shipments/{shipment}/eta', [EtaController::class, 'update'])->name('shipments.eta.update');
    Route::post('shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('shipments.exceptions.store');
    Route::patch('exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');

    Route::resource('carriers', CarrierController::class)->except('show');
    Route::resource('locations', LocationController::class)->except('show');
    Route::resource('scenarios', ScenarioController::class)->only(['index', 'edit', 'update']);
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', fn () => 'Admin area')->name('admin.index');
});

Route::middleware(['auth', 'role:admin,operator'])->prefix('operations')->group(function () {
    Route::get('/', fn () => 'Operations area')->name('operations.index');
});

require __DIR__.'/auth.php';
