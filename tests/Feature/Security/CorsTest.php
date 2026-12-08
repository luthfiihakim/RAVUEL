<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_foreign_origins_receive_no_cors_headers(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->withHeaders(['Origin' => 'https://evil.example'])->getJson('/api/shipments');

        $response->assertOk();
        $this->assertFalse($response->headers->has('Access-Control-Allow-Origin'));
    }

    public function test_configured_origin_is_allowed(): void
    {
        $origin = config('cors.allowed_origins')[0];
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->withHeaders(['Origin' => $origin])->getJson('/api/shipments')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', $origin);
    }

    public function test_preflight_from_foreign_origin_is_not_granted(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'https://evil.example',
            'Access-Control-Request-Method' => 'DELETE',
            'Access-Control-Request-Headers' => 'authorization',
        ])->options('/api/shipments/1');

        $this->assertFalse($response->headers->has('Access-Control-Allow-Origin'));
    }

    public function test_credentials_are_never_allowed_cross_origin(): void
    {
        $this->assertFalse(config('cors.supports_credentials'));
        $this->assertNotContains('*', config('cors.allowed_origins'));
    }
}
