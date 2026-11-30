<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthApiController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', fn (Request $request) => $request->user());

    Route::get('/carriers', [ShipmentApiController::class, 'carriers']);
    Route::get('/locations', [ShipmentApiController::class, 'locations']);

    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::get('/shipments/{shipment}', [ShipmentApiController::class, 'show']);
    Route::get('/shipments/{shipment}/tracking', [ShipmentApiController::class, 'tracking']);
    Route::get('/shipments/{shipment}/exceptions', [ShipmentApiController::class, 'exceptions']);

    Route::middleware('role:admin,operator')->group(function () {
        Route::post('/carriers', [ShipmentApiController::class, 'storeCarrier']);
        Route::post('/locations', [ShipmentApiController::class, 'storeLocation']);

        Route::post('/shipments', [ShipmentApiController::class, 'store']);
        Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentApiController::class, 'update']);
        Route::post('/shipments/{shipment}/tracking', [ShipmentApiController::class, 'storeTracking']);
        Route::post('/shipments/{shipment}/exceptions', [ShipmentApiController::class, 'storeException']);
        Route::patch('/exceptions/{exception}', [ShipmentApiController::class, 'updateException']);
    });

    // Hapus shipment: admin saja (ShipmentPolicy::delete)
    Route::delete('/shipments/{shipment}', [ShipmentApiController::class, 'destroy'])->middleware('role:admin');
});
