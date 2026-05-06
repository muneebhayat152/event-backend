<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function book(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'seats' => 'required|integer|min:1'
        ]);

        $event = Event::findOrFail($request->event_id);

        if ($event->total_seats < $request->seats) {
            return response()->json([
                'status' => false,
                'message' => 'Not enough seats available'
            ], 400);
        }

        DB::beginTransaction();

        try {

            // ✅ EXISTING BOOKING CHECK
            $booking = Booking::where('user_id', Auth::id())
                ->where('event_id', $request->event_id)
                ->first();

            // ✅ OPTIONAL LIMIT (SET NULL TO REMOVE LIMIT)
            $maxLimit = null; // 👉 change to null if you want NO LIMIT

            $alreadyBooked = $booking ? $booking->seats_booked : 0;
            $newTotal = $alreadyBooked + $request->seats;

            // ✅ SMART LIMIT CHECK (BETTER MESSAGE)
            if ($maxLimit !== null && $newTotal > $maxLimit) {

                $remaining = $maxLimit - $alreadyBooked;

                return response()->json([
                    'status' => false,
                    'message' => "You already booked {$alreadyBooked} seats. You can book only {$remaining} more."
                ], 400);
            }

            if ($booking) {
                $booking->seats_booked += $request->seats;
                $booking->save();
            } else {
                $booking = Booking::create([
                    'user_id' => Auth::id(),
                    'event_id' => $request->event_id,
                    'seats_booked' => $request->seats
                ]);
            }

            $event->total_seats -= $request->seats;
            $event->save();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Booking successful',
                'data' => $booking
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Booking failed'
            ], 500);
        }
    }

    public function history()
    {
        $bookings = Booking::with('event')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => $bookings
        ]);
    }

    public function cancel(int $id)
    {
        $booking = Booking::where('id', $id)
            ->where('user_id', Auth::id())
            ->first();

        if (!$booking) {
            return response()->json([
                'status' => false,
                'message' => 'Booking not found'
            ], 404);
        }

        DB::beginTransaction();

        try {
            $event = Event::find($booking->event_id);

            if ($event) {
                $event->total_seats += $booking->seats_booked;
                $event->save();
            }

            $booking->delete();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Booking cancelled successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Cancel failed'
            ], 500);
        }
    }
}