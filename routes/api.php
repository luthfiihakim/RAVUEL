<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\EtaController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\GeocodeController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ScenarioController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::middleware('throttle:auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('user', [AuthController::class, 'user'])->name('user');

        Route::apiResource('shipments', ShipmentController::class);
        Route::get('shipments/{shipment}/tracking', [TrackingController::class, 'index'])->name('shipments.tracking.index');
        Route::post('shipments/{shipment}/tracking', [TrackingController::class, 'store'])->name('shipments.tracking.store');
        Route::patch('shipments/{shipment}/eta', [EtaController::class, 'update'])->name('shipments.eta.update');
        Route::get('shipments/{shipment}/exceptions', [ExceptionController::class, 'index'])->name('shipments.exceptions.index');
        Route::post('shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('shipments.exceptions.store');
        Route::patch('exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');

        Route::get('shipments/{shipment}/map', [MapController::class, 'map'])->name('shipments.map');
        Route::get('shipments/{shipment}/weather', [MapController::class, 'weather'])->middleware('throttle:external')->name('shipments.weather');
        Route::get('geocode', GeocodeController::class)->middleware('throttle:external')->name('geocode');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

        Route::get('carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::post('carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::get('locations', [LocationController::class, 'index'])->name('locations.index');
        Route::post('locations', [LocationController::class, 'store'])->name('locations.store');
        Route::get('scenarios', [ScenarioController::class, 'index'])->name('scenarios.index');
        Route::put('scenarios/{scenario}', [ScenarioController::class, 'update'])->name('scenarios.update');
    });
});
