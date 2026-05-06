<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\AdminController;

// Test API
Route::get('/test', function () {
    return response()->json([
        'message' => 'API is working'
    ]);
});

// AUTH
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// PUBLIC EVENTS
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);
Route::get('/search', [EventController::class, 'search']);

// CATEGORY FILTER
Route::get('/category/{category}', [EventController::class, 'filterByCategory']);

// UPCOMING EVENTS
Route::get('/upcoming', [EventController::class, 'upcoming']);

// PROTECTED
Route::middleware('auth:sanctum')->group(function () {

    // EVENTS
    Route::post('/events', [EventController::class, 'store']);
    Route::put('/events/{id}', [EventController::class, 'update']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);

    // BOOKINGS
    Route::post('/book', [BookingController::class, 'book']);
    Route::get('/my-bookings', [BookingController::class, 'history']);
    Route::delete('/booking/{id}', [BookingController::class, 'cancel']);

    // ✅ ADMIN ROUTES (FIXED ONLY)
    Route::get('/admin/users', [AdminController::class, 'users']);
    Route::get('/admin/bookings', [AdminController::class, 'bookings']);

    // ✅ NEW DELETE ROUTES (ADDED)
    Route::delete('/admin/user/{id}', [AdminController::class, 'deleteUser']);
    Route::delete('/admin/booking/{id}', [AdminController::class, 'deleteBooking']);

});