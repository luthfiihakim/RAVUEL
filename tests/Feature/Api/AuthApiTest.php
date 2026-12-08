<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_customer_and_returns_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('data.user.role', 'customer');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertSame(UserRole::Customer, User::where('email', 'new@example.com')->first()->role);
    }

    public function test_register_validates_input(): void
    {
        $this->postJson('/api/register', ['email' => 'bad'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonStructure(['errors' => ['name', 'email', 'password']]);
    }

    public function test_login_returns_token(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type']]);
    }

    public function test_login_rejects_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-pass'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'wrong-pass'])->assertStatus(401);
        }

        $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'wrong-pass'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Too many requests.');
    }

    public function test_protected_routes_require_token(): void
    {
        $this->getJson('/api/shipments')->assertStatus(401)->assertJsonPath('message', 'Unauthenticated.');
        $this->getJson('/api/user')->assertStatus(401);
    }

    public function test_user_endpoint_and_logout_revoke_token(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])->json('data.token');

        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.email', $user->email);
        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->getJson('/api/nope')->assertStatus(404)->assertJsonStructure(['message']);
    }
}
