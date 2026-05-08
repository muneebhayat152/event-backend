<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class BookingController extends Controller
{
    private function ensureBookingApprovalColumns(): void
    {
        if (!Schema::hasColumn('bookings', 'status')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('status')->default('pending_admin')->after('seats_booked');
            });
        }

        if (!Schema::hasColumn('bookings', 'admin_approved_by')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->unsignedBigInteger('admin_approved_by')->nullable()->after('status');
            });
        }

        if (!Schema::hasColumn('bookings', 'super_admin_approved_by')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->unsignedBigInteger('super_admin_approved_by')->nullable()->after('admin_approved_by');
            });
        }
    }

    public function book(Request $request)
    {
        $this->ensureBookingApprovalColumns();

        $request->validate([
            'event_id' => 'required|exists:events,id',
            'seats' => 'required|integer|min:1'
        ]);

        $event = Event::findOrFail($request->event_id);

        if ($event->status !== 'approved') {
            return response()->json([
                'status' => false,
                'message' => 'This event is not open for booking yet'
            ], 400);
        }

        if (($event->available_seats ?? $event->total_seats) < $request->seats) {
            return response()->json([
                'status' => false,
                'message' => 'Not enough seats available'
            ], 400);
        }

        DB::beginTransaction();

        try {

            // Keep each booking request as a separate row to avoid
            // over/under counting seats when users re-book the same event.
            $booking = Booking::create([
                'user_id' => Auth::id(),
                'event_id' => $request->event_id,
                'seats_booked' => $request->seats,
                'status' => 'pending_admin',
                'admin_approved_by' => null,
                'super_admin_approved_by' => null,
            ]);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Booking submitted for approval',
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
        $this->ensureBookingApprovalColumns();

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
        $this->ensureBookingApprovalColumns();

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

            if ($event && $booking->status === 'approved') {
                $event->available_seats += $booking->seats_booked;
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