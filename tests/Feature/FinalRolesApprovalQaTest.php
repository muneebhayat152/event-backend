<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinalRolesApprovalQaTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst(str_replace('_', ' ', $role)),
            'email' => $email,
            'password' => Hash::make('password123'),
            'is_admin' => in_array($role, ['admin', 'super_admin'], true),
            'role' => $role,
        ]);
    }

    public function test_user_admin_and_super_admin_access_boundaries(): void
    {
        $user = $this->makeUser('user', 'user@qa.test');
        $admin = $this->makeUser('admin', 'admin@qa.test');
        $superAdmin = $this->makeUser('super_admin', 'superadmin@qa.test');

        Sanctum::actingAs($user);
        $this->getJson('/api/admin/users')->assertStatus(403);

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/users')->assertOk();
        $this->deleteJson("/api/admin/user/{$user->id}")->assertStatus(403);

        Sanctum::actingAs($superAdmin);
        $this->deleteJson("/api/admin/user/{$user->id}")->assertOk();
    }

    public function test_admin_can_finalize_booking_even_when_super_admin_exists(): void
    {
        $customer = $this->makeUser('user', 'customer@qa.test');
        $admin = $this->makeUser('admin', 'admin2@qa.test');
        $superAdmin = $this->makeUser('super_admin', 'superadmin2@qa.test');

        $event = Event::create([
            'title' => 'Qa Event',
            'description' => 'Qa Event Description',
            'category' => 'Qa',
            'location' => 'Lahore',
            'event_date' => now()->addDays(5)->toDateString(),
            'event_time' => '18:00:00',
            'total_seats' => 100,
            'available_seats' => 100,
            'status' => 'approved',
            'approved_by' => $superAdmin->id,
        ]);

        Sanctum::actingAs($customer);
        $this->postJson('/api/book', [
            'event_id' => $event->id,
            'seats' => 5,
        ])->assertOk();

        $booking = Booking::where('user_id', $customer->id)->where('event_id', $event->id)->firstOrFail();
        $this->assertSame('pending_admin', $booking->status);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/admin/booking/{$booking->id}/approve")->assertOk();

        $booking->refresh();
        $event->refresh();
        $this->assertSame('approved', $booking->status);
        $this->assertSame($admin->id, $booking->admin_approved_by);
        $this->assertSame(95, (int) $event->available_seats);

        Sanctum::actingAs($superAdmin);
        $this->patchJson("/api/admin/booking/{$booking->id}/approve")->assertOk();

        $booking->refresh();
        $event->refresh();
        $this->assertSame('approved', $booking->status);
        $this->assertNull($booking->super_admin_approved_by);
        $this->assertSame(95, (int) $event->available_seats);
    }

    public function test_repeat_booking_creates_new_request_and_keeps_seat_math_correct(): void
    {
        $customer = $this->makeUser('user', 'repeatcustomer@qa.test');
        $admin = $this->makeUser('admin', 'repeatadmin@qa.test');
        $superAdmin = $this->makeUser('super_admin', 'repeatsuper@qa.test');

        $event = Event::create([
            'title' => 'Repeat Qa Event',
            'description' => 'Repeat Qa Event Description',
            'category' => 'Qa',
            'location' => 'Lahore',
            'event_date' => now()->addDays(5)->toDateString(),
            'event_time' => '19:00:00',
            'total_seats' => 1000,
            'available_seats' => 1000,
            'status' => 'approved',
            'approved_by' => $superAdmin->id,
        ]);

        Sanctum::actingAs($customer);
        $this->postJson('/api/book', ['event_id' => $event->id, 'seats' => 250])->assertOk();
        $this->postJson('/api/book', ['event_id' => $event->id, 'seats' => 50])->assertOk();

        $bookings = Booking::where('user_id', $customer->id)->where('event_id', $event->id)->orderBy('id')->get();
        $this->assertCount(2, $bookings);

        Sanctum::actingAs($admin);
        foreach ($bookings as $booking) {
            $this->patchJson("/api/admin/booking/{$booking->id}/approve")->assertOk();
        }

        Sanctum::actingAs($superAdmin);
        foreach ($bookings as $booking) {
            $this->patchJson("/api/admin/booking/{$booking->id}/approve")->assertOk();
        }

        $event->refresh();
        $this->assertSame(700, (int) $event->available_seats);

        Sanctum::actingAs($customer);
        $eventsResponse = $this->getJson('/api/events')->assertOk()->json('data.data');
        $eventFromApi = collect($eventsResponse)->firstWhere('id', $event->id);
        $this->assertNotNull($eventFromApi);
        $this->assertSame(700, (int) $eventFromApi['available_seats']);
    }

    public function test_admin_can_finalize_booking_when_no_super_admin_exists(): void
    {
        $customer = $this->makeUser('user', 'nosupercustomer@qa.test');
        $admin = $this->makeUser('admin', 'nosuperadmin@qa.test');

        $event = Event::create([
            'title' => 'No Super Admin Event',
            'description' => 'Fallback approval event',
            'category' => 'Qa',
            'location' => 'Lahore',
            'event_date' => now()->addDays(3)->toDateString(),
            'event_time' => '12:00:00',
            'total_seats' => 120,
            'available_seats' => 120,
            'status' => 'approved',
            'approved_by' => null,
        ]);

        Sanctum::actingAs($customer);
        $this->postJson('/api/book', [
            'event_id' => $event->id,
            'seats' => 20,
        ])->assertOk();

        $booking = Booking::where('user_id', $customer->id)->where('event_id', $event->id)->firstOrFail();
        $this->assertSame('pending_admin', $booking->status);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/admin/booking/{$booking->id}/approve")
            ->assertOk()
            ->assertJsonFragment([
                'message' => 'Booking approved by admin',
            ]);

        $booking->refresh();
        $event->refresh();
        $this->assertSame('approved', $booking->status);
        $this->assertSame($admin->id, $booking->admin_approved_by);
        $this->assertNull($booking->super_admin_approved_by);
        $this->assertSame(100, (int) $event->available_seats);
    }

    public function test_rejecting_approved_booking_restores_seats(): void
    {
        $customer = $this->makeUser('user', 'rejectrestore@qa.test');
        $admin = $this->makeUser('admin', 'rejectrestoreadmin@qa.test');
        $superAdmin = $this->makeUser('super_admin', 'rejectrestoresuper@qa.test');

        $event = Event::create([
            'title' => 'Reject Restore Event',
            'description' => 'Test reject restores seats',
            'category' => 'Qa',
            'location' => 'Lahore',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '10:00:00',
            'total_seats' => 80,
            'available_seats' => 80,
            'status' => 'approved',
            'approved_by' => $superAdmin->id,
        ]);

        Sanctum::actingAs($customer);
        $this->postJson('/api/book', [
            'event_id' => $event->id,
            'seats' => 12,
        ])->assertOk();

        $booking = Booking::where('user_id', $customer->id)->firstOrFail();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/admin/booking/{$booking->id}/approve")->assertOk();
        $event->refresh();
        $this->assertSame(68, (int) $event->available_seats);

        $this->patchJson("/api/admin/booking/{$booking->id}/reject")->assertOk();
        $event->refresh();
        $this->assertSame(80, (int) $event->available_seats);
        $booking->refresh();
        $this->assertSame('rejected', $booking->status);
    }

    public function test_deleting_user_restores_only_approved_booking_seats(): void
    {
        $customer = $this->makeUser('user', 'deletecustomer@qa.test');
        $superAdmin = $this->makeUser('super_admin', 'deletesuper@qa.test');

        $event = Event::create([
            'title' => 'Restore Seats Event',
            'description' => 'Restore seats on user delete',
            'category' => 'Qa',
            'location' => 'Lahore',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '16:00:00',
            'total_seats' => 200,
            'available_seats' => 150,
            'status' => 'approved',
            'approved_by' => $superAdmin->id,
        ]);

        Booking::create([
            'user_id' => $customer->id,
            'event_id' => $event->id,
            'seats_booked' => 30,
            'status' => 'approved',
            'admin_approved_by' => null,
            'super_admin_approved_by' => $superAdmin->id,
        ]);

        Booking::create([
            'user_id' => $customer->id,
            'event_id' => $event->id,
            'seats_booked' => 20,
            'status' => 'rejected',
            'admin_approved_by' => null,
            'super_admin_approved_by' => null,
        ]);

        Sanctum::actingAs($superAdmin);
        $this->deleteJson("/api/admin/user/{$customer->id}")->assertOk();

        $event->refresh();
        $this->assertSame(180, (int) $event->available_seats);
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertDatabaseMissing('bookings', ['user_id' => $customer->id]);
    }
}

