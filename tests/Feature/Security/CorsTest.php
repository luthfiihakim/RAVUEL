<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_foreign_origins_are_never_echoed_back(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->withHeaders(['Origin' => 'https://evil.example'])->getJson('/api/shipments');

        $response->assertOk();
        $this->assertNotContains($response->headers->get('Access-Control-Allow-Origin'), ['https://evil.example', '*']);
    }

    public function test_configured_origin_is_allowed(): void
    {
        $origin = config('cors.allowed_origins')[0];
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->withHeaders(['Origin' => $origin])->getJson('/api/shipments')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', $origin);
    }

    public function test_preflight_never_grants_a_foreign_origin(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'https://evil.example',
            'Access-Control-Request-Method' => 'DELETE',
            'Access-Control-Request-Headers' => 'authorization',
        ])->options('/api/shipments/1');

        $this->assertNotContains($response->headers->get('Access-Control-Allow-Origin'), ['https://evil.example', '*']);
        $this->assertFalse($response->headers->has('Access-Control-Allow-Credentials'));
    }

    public function test_credentials_are_never_allowed_cross_origin(): void
    {
        $this->assertFalse(config('cors.supports_credentials'));
        $this->assertNotContains('*', config('cors.allowed_origins'));
    }
}
