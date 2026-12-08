<?php

namespace Tests\Feature\Security;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesPayloads;
use Tests\TestCase;

class InjectionAndXssTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayloads;

    public static function sqlPayloads(): array
    {
        return [
            'quote or' => ["' OR '1'='1"],
            'drop table' => ["'; DROP TABLE shipments; --"],
            'comment' => ["%' OR 1=1 --"],
            'union' => ["' UNION SELECT * FROM users --"],
            'backslash' => ['\\'],
            'percent' => ['%'],
        ];
    }

    #[DataProvider('sqlPayloads')]
    public function test_search_is_safe_against_sql_injection(string $payload): void
    {
        $admin = User::factory()->admin()->create();
        Shipment::factory()->count(3)->create();

        $this->actingAs($admin)->get(route('shipments.index', ['search' => $payload]))->assertOk()
            ->assertViewHas('shipments', fn ($page) => $page->total() === 0);

        Sanctum::actingAs($admin);
        $this->getJson('/api/shipments?'.http_build_query(['search' => $payload]))->assertOk()->assertJsonCount(0, 'data');

        $this->assertSame(3, Shipment::count());
    }

    public function test_sort_and_filter_parameters_are_whitelisted(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        foreach (['id;DROP TABLE users', 'created_at desc', '(select 1)', 'password', '-password'] as $sort) {
            $this->getJson('/api/shipments?'.http_build_query(['sort' => $sort]))->assertStatus(422);
        }

        $this->getJson('/api/shipments?status='.urlencode("BOOKED' OR '1'='1"))->assertStatus(422);
        $this->getJson('/api/shipments?carrier_id='.urlencode('1 OR 1=1'))->assertStatus(422);
    }

    public function test_user_supplied_text_is_escaped_on_every_page(): void
    {
        $operator = User::factory()->operator()->create();
        $admin = User::factory()->admin()->create();
        $customer = User::factory(['name' => '<b>XSS_MARKER_NAME</b>', 'company_name' => '<i>XSS_MARKER_COMPANY</i>'])->create();

        Sanctum::actingAs($operator);

        $id = $this->postJson('/api/shipments', $this->shipmentPayload($customer, [
            'cargo_type' => '<script>XSS_MARKER_CARGO</script>',
            'items' => [['description' => '<script>XSS_MARKER_ITEM</script>', 'quantity' => 1]],
        ]))->assertCreated()->json('data.id');

        $this->postJson("/api/shipments/{$id}/tracking", [
            'event_type' => 'CHECKPOINT',
            'occurred_at' => now()->subMinute()->toIso8601String(),
            'location_name' => '<script>XSS_MARKER_PLACE</script>',
            'latitude' => 1.1,
            'longitude' => 103.1,
            'description' => '<script>XSS_MARKER_EVENT</script>',
        ])->assertCreated();

        $this->postJson("/api/shipments/{$id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => '<script>XSS_MARKER_EXCEPTION</script>',
        ])->assertCreated();

        $pages = [
            [$admin, route('shipments.show', $id)],
            [$admin, route('shipments.index')],
            [$admin, route('audit.index')],
            [$admin, route('dashboard')],
            [$admin, route('map.index')],
            [$customer, route('notifications.index')],
            [$customer, route('shipments.show', $id)],
        ];

        foreach ($pages as [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            $this->assertDoesNotMatchRegularExpression('/<script>XSS_MARKER|<b>XSS_MARKER|<i>XSS_MARKER/', $html, "Unescaped markup on {$url}");
        }

        $this->actingAs($admin)->get(route('shipments.show', $id))
            ->assertSee('&lt;script&gt;XSS_MARKER_CARGO&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;XSS_MARKER_EVENT&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;XSS_MARKER_EXCEPTION&lt;/script&gt;', false);
    }

    public function test_json_embedded_in_pages_cannot_break_out_of_the_script_tag(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create();
        $shipment->origin->forceFill(['name' => '</script><script>XSS_MARKER_BREAKOUT</script>'])->save();

        $html = $this->actingAs($admin)->get(route('shipments.show', $shipment))->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>XSS_MARKER_BREAKOUT', $html);
        $this->assertStringNotContainsString('</script><script>XSS', $html);
    }

    public function test_api_returns_json_content_type_and_never_html(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        Shipment::factory()->create(['cargo_type' => '<script>alert(1)</script>']);

        $response = $this->getJson('/api/shipments')->assertOk();

        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
