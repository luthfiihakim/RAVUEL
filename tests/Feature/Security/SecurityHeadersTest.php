<?php

namespace Tests\Feature\Security;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private function nonceFrom($response): string
    {
        $header = $response->headers->get('Content-Security-Policy') ?? $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertNotNull($header);
        $this->assertSame(1, preg_match("/'nonce-([A-Za-z0-9+\/=]+)'/", $header, $m));

        return $m[1];
    }

    public function test_baseline_headers_are_present_on_html_pages(): void
    {
        $response = $this->get('/login')->assertOk();

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    public function test_csp_report_only_mode_does_not_enforce(): void
    {
        config(['security.csp_mode' => 'report-only']);

        $response = $this->get('/login');

        $this->assertTrue($response->headers->has('Content-Security-Policy-Report-Only'));
        $this->assertFalse($response->headers->has('Content-Security-Policy'));
    }

    public function test_enforced_policy_is_strict(): void
    {
        config(['security.csp_mode' => 'enforce']);

        $response = $this->get('/login');
        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $policy);
        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringContainsString("base-uri 'self'", $policy);
        $this->assertStringContainsString("form-action 'self'", $policy);

        preg_match('/script-src ([^;]+)/', $policy, $m);
        $this->assertStringNotContainsString("'unsafe-inline'", $m[1]);
        $this->assertStringNotContainsString('*', $m[1]);
    }

    public function test_csp_can_be_switched_off(): void
    {
        config(['security.csp_mode' => 'off']);

        $response = $this->get('/login');

        $this->assertFalse($response->headers->has('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Content-Security-Policy-Report-Only'));
        $response->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_nonce_changes_per_request_and_is_applied_to_inline_scripts(): void
    {
        $admin = User::factory()->admin()->create();

        $first = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $second = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

        $nonce = $this->nonceFrom($first);
        $this->assertNotSame($nonce, $this->nonceFrom($second));
        $first->assertSee('nonce="'.$nonce.'"', false);
    }

    public function test_every_inline_script_carries_a_nonce(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create();

        $pages = [
            route('dashboard'),
            route('map.index'),
            route('shipments.show', $shipment),
            route('locations.create'),
            route('shipments.index'),
            route('shipments.create'),
        ];

        foreach ($pages as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

            $this->assertSame(
                0,
                preg_match('/<script(?![^>]*\bsrc=)(?![^>]*\bnonce=)[^>]*>/i', $html),
                "Inline script without nonce on {$url}"
            );
        }
    }

    public function test_authenticated_pages_are_not_cached(): void
    {
        $this->get('/login')->assertOk();

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_hsts_is_only_sent_over_https(): void
    {
        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_api_responses_have_hardening_headers_without_csp(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->getJson('/api/shipments')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertFalse($response->headers->has('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Content-Security-Policy-Report-Only'));
    }

    public function test_error_pages_also_get_headers(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
    }
}
