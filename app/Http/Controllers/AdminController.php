<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Booking;

class AdminController extends Controller
{
    // ✅ GET ALL USERS
    public function users()
    {
        return response()->json([
            'status' => true,
            'data' => User::all()
        ]);
    }

    // ✅ GET ALL BOOKINGS
    public function bookings()
    {
        return response()->json([
            'status' => true,
            'data' => Booking::with(['user', 'event'])->get()
        ]);
    }

    // ✅ DELETE USER (NEW — ADDED ONLY)
    public function deleteUser($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found'
            ], 404);
        }

        $user->delete();

        return response()->json([
            'status' => true,
            'message' => 'User deleted successfully'
        ]);
    }

    // ✅ DELETE BOOKING (NEW — ADDED ONLY)
    public function deleteBooking($id)
    {
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json([
                'status' => false,
                'message' => 'Booking not found'
            ], 404);
        }

        $booking->delete();

        return response()->json([
            'status' => true,
            'message' => 'Booking deleted successfully'
        ]);
    }
}