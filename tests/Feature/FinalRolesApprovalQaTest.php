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

    public function test_two_stage_booking_approval_flow_works_end_to_end(): void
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
        $this->assertSame('pending_super_admin', $booking->status);
        $this->assertSame($admin->id, $booking->admin_approved_by);

        Sanctum::actingAs($superAdmin);
        $this->patchJson("/api/admin/booking/{$booking->id}/approve")->assertOk();

        $booking->refresh();
        $event->refresh();
        $this->assertSame('approved', $booking->status);
        $this->assertSame($superAdmin->id, $booking->super_admin_approved_by);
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
}

