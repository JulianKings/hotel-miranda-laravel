<?php

/*
 * The dashboard's API, under /api: the hotel-miranda-dashboard front end reads and edits the hotel's data here with
 * the same paths and answers as the old Node API it replaces, so only its VITE_APP_API_URL changes (to .../api).
 * Staff sign in at POST /api/login and send the token they get as "Authorization: Bearer <token>".
 */

use App\Http\Controllers\Api\AmenityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\StaffController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Hotel Miranda',
    'routes' => [
        ['/login POST'],
        ['/user GET', '/user POST', '/user/sso GET', '/user/:id GET', '/user/:id PUT', '/user/:id DELETE'],
        ['/room GET', '/room POST', '/room/:id GET', '/room/:id PUT', '/room/:id DELETE'],
        ['/bookings GET', '/bookings POST', '/bookings/:id GET', '/bookings/:id PUT', '/bookings/:id DELETE'],
        ['/contact GET', '/contact POST', '/contact/:id GET', '/contact/:id PUT', '/contact/:id DELETE'],
        ['/amenities GET', '/amenities POST', '/amenities/:id GET', '/amenities/:id PUT', '/amenities/:id DELETE'],
        ['/client GET', '/client/:id GET', '/client/:id DELETE'],
    ],
]));

Route::post('/login', LoginController::class)->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('/user/sso', [StaffController::class, 'sso']);

    $resources = [
        'user' => StaffController::class,
        'room' => RoomController::class,
        'bookings' => BookingController::class,
        'contact' => ContactController::class,
        'amenities' => AmenityController::class,
    ];

    foreach ($resources as $path => $controller) {
        Route::get("/{$path}", [$controller, 'index']);
        Route::post("/{$path}", [$controller, 'store']);
        Route::get("/{$path}/{id}", [$controller, 'show']);
        Route::put("/{$path}/{id}", [$controller, 'update']);
        Route::delete("/{$path}/{id}", [$controller, 'destroy']);
    }

    Route::get('/client', [ClientController::class, 'index']);
    Route::get('/client/{id}', [ClientController::class, 'show']);
    Route::delete('/client/{id}', [ClientController::class, 'destroy']);
});
