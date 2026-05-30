<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\AdminController;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'Event Management System API',
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::middleware('throttle:12,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);
Route::get('/search', [EventController::class, 'search']);
Route::get('/category/{category}', [EventController::class, 'filterByCategory']);
Route::get('/upcoming', [EventController::class, 'upcoming']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/book', [BookingController::class, 'book']);
    Route::get('/my-bookings', [BookingController::class, 'history']);
    Route::delete('/booking/{id}', [BookingController::class, 'cancel']);

    Route::middleware('is_admin')->group(function () {
        Route::post('/events', [EventController::class, 'store']);
        Route::put('/events/{id}', [EventController::class, 'update']);

        Route::get('/admin/users', [AdminController::class, 'users']);
        Route::get('/admin/bookings', [AdminController::class, 'bookings']);
        Route::get('/admin/events', [AdminController::class, 'events']);
        Route::get('/admin/audit-logs', [AdminController::class, 'auditLogs']);

        Route::patch('/admin/event/{id}/approve', [AdminController::class, 'approveEvent']);
        Route::patch('/admin/event/{id}/reject', [AdminController::class, 'rejectEvent']);
        Route::patch('/admin/booking/{id}/approve', [AdminController::class, 'approveBooking']);
        Route::patch('/admin/booking/{id}/reject', [AdminController::class, 'rejectBooking']);
        Route::patch('/admin/user/{id}/make-super-admin', [AdminController::class, 'makeSuperAdmin']);
    });

    Route::middleware('is_super_admin')->group(function () {
        Route::patch('/admin/user/{id}/promote', [AdminController::class, 'promoteUser']);
        Route::patch('/admin/user/{id}/demote', [AdminController::class, 'demoteUser']);

        Route::delete('/events/{id}', [EventController::class, 'destroy']);
        Route::delete('/admin/event/{id}', [AdminController::class, 'deleteEvent']);
        Route::delete('/admin/user/{id}', [AdminController::class, 'deleteUser']);
        Route::delete('/admin/booking/{id}', [AdminController::class, 'deleteBooking']);
    });
});
