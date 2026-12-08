<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ApiTokenSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function login(User $user): string
    {
        return $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'expires_at']])
            ->json('data.token');
    }

    public function test_tokens_expire_after_the_configured_lifetime(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $token = $this->login($user);

        $stored = PersonalAccessToken::first();
        $this->assertNotNull($stored->expires_at);
        $this->assertEqualsWithDelta(now()->addMinutes(config('security.token_ttl_minutes'))->getTimestamp(), $stored->expires_at->getTimestamp(), 5);

        $this->withToken($token)->getJson('/api/user')->assertOk();

        $this->travel(config('security.token_ttl_minutes') + 1)->minutes();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/user')->assertStatus(401);
    }

    public function test_token_stops_working_after_logout(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $token = $this->login($user);

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/user')->assertStatus(401);
    }

    public function test_malformed_and_foreign_tokens_are_rejected(): void
    {
        foreach (['garbage', '1|notarealtoken', 'Bearer', str_repeat('a', 80)] as $token) {
            $this->app['auth']->forgetGuards();
            $this->withToken($token)->getJson('/api/user')->assertStatus(401);
        }
    }

    public function test_token_is_stored_hashed(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $token = $this->login($user);
        $plain = explode('|', $token, 2)[1];

        $this->assertNotSame($plain, PersonalAccessToken::first()->token);
        $this->assertSame(hash('sha256', $plain), PersonalAccessToken::first()->token);
    }

    public function test_token_cannot_be_sent_in_the_query_string(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $token = $this->login($user);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/user?token='.urlencode($token))->assertStatus(401);
        $this->getJson('/api/user?api_token='.urlencode($token))->assertStatus(401);
    }
}
