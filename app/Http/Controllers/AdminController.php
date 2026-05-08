<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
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

    private function ensureRoleColumn(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('user')->after('is_admin');
            });

            DB::table('users')
                ->where('is_admin', true)
                ->update(['role' => 'admin']);
        }
    }

    private function actorRole(): string
    {
        $this->ensureRoleColumn();
        return Auth::user()?->role ?? 'user';
    }

    public function users()
    {
        $this->ensureRoleColumn();

        return response()->json([
            'status' => true,
            'data' => User::latest()->get(),
        ]);
    }

    public function bookings()
    {
        $this->ensureBookingApprovalColumns();

        return response()->json([
            'status' => true,
            'data' => Booking::with(['user', 'event'])->latest()->get(),
        ]);
    }

    public function events()
    {
        try {
            $events = Event::latest()->get();
        } catch (QueryException $e) {
            // Backward compatibility for databases not migrated yet.
            $events = Event::query()
                ->select(['id', 'title', 'description', 'category', 'location', 'event_date', 'event_time', 'total_seats', 'available_seats', 'created_at', 'updated_at'])
                ->latest()
                ->get()
                ->map(function ($event) {
                    $event->status = 'approved';
                    $event->approved_by = null;
                    return $event;
                });
        }

        return response()->json([
            'status' => true,
            'data' => $events,
        ]);
    }

    public function auditLogs()
    {
        try {
            $logs = AuditLog::with('admin')->latest()->limit(100)->get();
        } catch (QueryException $e) {
            // Backward compatibility for databases not migrated yet.
            $logs = collect([]);
        }

        return response()->json([
            'status' => true,
            'data' => $logs,
        ]);
    }

    public function deleteUser($id)
    {
        $this->ensureBookingApprovalColumns();
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return response()->json([
                'status' => false,
                'message' => 'You cannot delete your own admin account',
            ], 400);
        }

        DB::transaction(function () use ($user) {
            $approvedBookings = Booking::where('user_id', $user->id)
                ->whereRaw('LOWER(TRIM(COALESCE(status, ""))) = ?', ['approved'])
                ->lockForUpdate()
                ->get();

            foreach ($approvedBookings as $booking) {
                $event = Event::where('id', $booking->event_id)->lockForUpdate()->first();
                if ($event) {
                    $event->available_seats += (int) $booking->seats_booked;
                    $event->save();
                }
            }

            $user->delete();
        });

        $this->logAction('delete_user', 'user', $user->id, "Deleted user {$user->email}");

        return response()->json([
            'status' => true,
            'message' => 'User deleted successfully',
        ]);
    }

    public function deleteBooking($id)
    {
        $this->ensureBookingApprovalColumns();
        $booking = Booking::findOrFail($id);

        DB::transaction(function () use ($booking) {
            $event = Event::find($booking->event_id);
            if ($event && $booking->status === 'approved') {
                $event->available_seats += $booking->seats_booked;
                $event->save();
            }
            $booking->delete();
        });

        $this->logAction('delete_booking', 'booking', $booking->id, "Deleted booking #{$booking->id}");

        return response()->json([
            'status' => true,
            'message' => 'Booking deleted successfully',
        ]);
    }

    public function deleteEvent($id)
    {
        $event = Event::findOrFail($id);
        $event->delete();
        $this->logAction('delete_event', 'event', $event->id, "Deleted event {$event->title}");

        return response()->json([
            'status' => true,
            'message' => 'Event deleted successfully',
        ]);
    }

    public function promoteUser($id)
    {
        $this->ensureRoleColumn();
        $user = User::findOrFail($id);
        $user->is_admin = true;
        $user->role = 'admin';
        $user->save();

        $this->logAction('promote_user', 'user', $user->id, "Promoted {$user->email} to admin");

        return response()->json([
            'status' => true,
            'message' => 'User promoted to admin',
            'data' => $user,
        ]);
    }

    public function demoteUser($id)
    {
        $this->ensureRoleColumn();
        $user = User::findOrFail($id);
        if ($user->id === Auth::id()) {
            return response()->json([
                'status' => false,
                'message' => 'You cannot demote your own account',
            ], 400);
        }

        $user->is_admin = false;
        $user->role = 'user';
        $user->save();

        $this->logAction('demote_user', 'user', $user->id, "Demoted {$user->email} from admin");

        return response()->json([
            'status' => true,
            'message' => 'User demoted',
            'data' => $user,
        ]);
    }

    public function approveEvent($id)
    {
        $event = Event::findOrFail($id);
        $actor = Auth::user();

        if ($actor->isSuperAdmin()) {
            $event->status = 'approved';
            $event->approved_by = $actor->id;
            $this->logAction('approve_event_super_admin', 'event', $event->id, "Super admin approved event {$event->title}");
        } else {
            $event->status = 'pending_super_admin';
            $event->approved_by = $actor->id;
            $this->logAction('approve_event_admin', 'event', $event->id, "Admin sent event {$event->title} for super admin approval");
        }
        $event->save();

        return response()->json([
            'status' => true,
            'message' => $actor->isSuperAdmin() ? 'Event approved' : 'Event forwarded to super admin',
            'data' => $event,
        ]);
    }

    public function rejectEvent($id)
    {
        $event = Event::findOrFail($id);
        $event->status = 'rejected';
        $event->approved_by = Auth::id();
        $event->save();

        $this->logAction('reject_event', 'event', $event->id, "Rejected event {$event->title}");

        return response()->json([
            'status' => true,
            'message' => 'Event rejected',
            'data' => $event,
        ]);
    }

    public function approveBooking($id)
    {
        $this->ensureBookingApprovalColumns();
        $booking = Booking::with('event')->findOrFail($id);
        $actor = Auth::user();

        if ($actor->isSuperAdmin()) {
            $result = DB::transaction(function () use ($booking, $actor) {
                $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
                $event = Event::where('id', $lockedBooking->event_id)->lockForUpdate()->first();

                if (!$event) {
                    abort(400, 'Event not found for this booking');
                }

                if ($lockedBooking->status === 'approved') {
                    return [
                        'booking' => $lockedBooking,
                        'message' => 'Booking is already approved',
                    ];
                }

                $availableSeats = $event->available_seats ?? $event->total_seats;
                if ($availableSeats < $lockedBooking->seats_booked) {
                    abort(400, 'Not enough seats available for approval');
                }

                $lockedBooking->status = 'approved';
                $lockedBooking->super_admin_approved_by = $actor->id;
                $lockedBooking->save();

                $event->available_seats = $availableSeats - $lockedBooking->seats_booked;
                $event->save();

                return [
                    'booking' => $lockedBooking,
                    'message' => 'Booking approved',
                ];
            });

            $booking = $result['booking'];
            $message = $result['message'];
            $this->logAction('approve_booking_super_admin', 'booking', $booking->id, "Super admin approved booking #{$booking->id}");
        } else {
            $result = DB::transaction(function () use ($booking, $actor) {
                $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
                $event = Event::where('id', $lockedBooking->event_id)->lockForUpdate()->first();

                if (!$event) {
                    abort(400, 'Event not found for this booking');
                }

                if ($lockedBooking->status === 'approved') {
                    return [
                        'booking' => $lockedBooking,
                        'message' => 'Booking is already approved',
                    ];
                }

                $availableSeats = $event->available_seats ?? $event->total_seats;
                if ($availableSeats < $lockedBooking->seats_booked) {
                    abort(400, 'Not enough seats available for approval');
                }

                $lockedBooking->status = 'approved';
                $lockedBooking->admin_approved_by = $actor->id;
                $lockedBooking->save();

                $event->available_seats = $availableSeats - $lockedBooking->seats_booked;
                $event->save();

                return [
                    'booking' => $lockedBooking,
                    'message' => 'Booking approved by admin',
                ];
            });

            $booking = $result['booking'];
            $message = $result['message'];
            $this->logAction('approve_booking_admin', 'booking', $booking->id, "Admin approved booking #{$booking->id}");
        }

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $booking->fresh(),
        ]);
    }

    public function rejectBooking($id)
    {
        $this->ensureBookingApprovalColumns();
        $booking = Booking::findOrFail($id);

        DB::transaction(function () use ($booking) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'approved') {
                $event = Event::where('id', $locked->event_id)->lockForUpdate()->first();
                if ($event) {
                    $event->available_seats += $locked->seats_booked;
                    $event->save();
                }
            }
            $locked->status = 'rejected';
            $locked->save();
        });

        $booking->refresh();

        $this->logAction('reject_booking', 'booking', $booking->id, "Rejected booking #{$booking->id}");

        return response()->json([
            'status' => true,
            'message' => 'Booking rejected',
            'data' => $booking,
        ]);
    }

    public function makeSuperAdmin($id)
    {
        $this->ensureRoleColumn();
        $actor = Auth::user();
        $isSelfActivation = $actor && $actor->id === (int) $id;
        $canSelfActivate = $isSelfActivation && $actor->isAdmin();

        if (!$actor->isSuperAdmin() && !$canSelfActivate) {
            return response()->json([
                'status' => false,
                'message' => 'Only super admin can perform this action',
            ], 403);
        }

        $user = User::findOrFail($id);
        $user->is_admin = true;
        $user->role = 'super_admin';
        $user->save();

        $this->logAction('promote_super_admin', 'user', $user->id, "Promoted {$user->email} to super admin");

        return response()->json([
            'status' => true,
            'message' => 'User promoted to super admin',
            'data' => $user,
        ]);
    }

    private function logAction(string $action, string $targetType, ?int $targetId, string $description, ?array $meta = null): void
    {
        AuditLog::create([
            'admin_id' => Auth::id(),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'description' => $description,
            'meta' => $meta,
        ]);
    }
}