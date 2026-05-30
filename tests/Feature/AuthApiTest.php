<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_and_logout_flow(): void
    {
        $register = $this->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'newuser@ems.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $register->assertCreated()
            ->assertJsonStructure(['message', 'token', 'user']);

        $token = $register->json('token');
        $this->assertEquals(1, PersonalAccessToken::count());

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJson(['message' => 'Logged out successfully']);

        $this->assertEquals(0, PersonalAccessToken::count());
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::create([
            'name' => 'Existing',
            'email' => 'exists@ems.test',
            'password' => Hash::make('Password123!'),
            'is_admin' => false,
            'role' => 'user',
        ]);

        $this->postJson('/api/login', [
            'email' => 'exists@ems.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_register_requires_password_confirmation(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Bad Register',
            'email' => 'bad@ems.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Mismatch123!',
        ])->assertStatus(422);
    }

    public function test_health_endpoint_is_public(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }
}
