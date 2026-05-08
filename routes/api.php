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
    // BOOKINGS
    Route::post('/book', [BookingController::class, 'book']);
    Route::get('/my-bookings', [BookingController::class, 'history']);
    Route::delete('/booking/{id}', [BookingController::class, 'cancel']);

    Route::middleware('is_admin')->group(function () {
        // EVENTS MANAGEMENT
        Route::post('/events', [EventController::class, 'store']);
        Route::put('/events/{id}', [EventController::class, 'update']);

        // ADMIN DASHBOARD
        Route::get('/admin/users', [AdminController::class, 'users']);
        Route::get('/admin/bookings', [AdminController::class, 'bookings']);
        Route::get('/admin/events', [AdminController::class, 'events']);
        Route::get('/admin/audit-logs', [AdminController::class, 'auditLogs']);

        // STAGE-1 APPROVALS (ADMIN/SUPER ADMIN)
        Route::patch('/admin/event/{id}/approve', [AdminController::class, 'approveEvent']);
        Route::patch('/admin/event/{id}/reject', [AdminController::class, 'rejectEvent']);
        Route::patch('/admin/booking/{id}/approve', [AdminController::class, 'approveBooking']);
        Route::patch('/admin/booking/{id}/reject', [AdminController::class, 'rejectBooking']);
        Route::patch('/admin/user/{id}/make-super-admin', [AdminController::class, 'makeSuperAdmin']);
    });

    Route::middleware('is_super_admin')->group(function () {
        // SUPER ADMIN USER CONTROL
        Route::patch('/admin/user/{id}/promote', [AdminController::class, 'promoteUser']);
        Route::patch('/admin/user/{id}/demote', [AdminController::class, 'demoteUser']);

        // SUPER ADMIN FINAL CONTROL
        Route::delete('/events/{id}', [EventController::class, 'destroy']);
        Route::delete('/admin/event/{id}', [AdminController::class, 'deleteEvent']);
        Route::delete('/admin/user/{id}', [AdminController::class, 'deleteUser']);
        Route::delete('/admin/booking/{id}', [AdminController::class, 'deleteBooking']);
    });
});