<?php

namespace Tests\Feature\Security;

use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesPayloads;
use Tests\Support\FakesExternalApis;
use Tests\TestCase;

class AuthorizationMatrixTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayloads;
    use FakesExternalApis;

    public static function matrix(): array
    {
        $cases = [];

        $add = function (string $method, string $uri, array $roles, ?array $payload = null) use (&$cases) {
            foreach ($roles as $role => $status) {
                $cases["{$method} {$uri} as {$role}"] = [$method, $uri, $payload, $role, $status];
            }
        };

        $readShipment = ['guest' => 401, 'other' => 403, 'owner' => 200, 'operator' => 200, 'admin' => 200];

        foreach (['/api/shipments/{shipment}', '/api/shipments/{shipment}/tracking', '/api/shipments/{shipment}/exceptions', '/api/shipments/{shipment}/map', '/api/shipments/{shipment}/weather'] as $uri) {
            $add('GET', $uri, $readShipment);
        }

        $staffOnly = ['guest' => 401, 'other' => 403, 'owner' => 403];

        $add('POST', '/api/shipments/{shipment}/tracking', $staffOnly, ['event_type' => 'CHECKPOINT', 'occurred_at' => '2020-01-01T00:00:00Z', 'latitude' => 1, 'longitude' => 1]);
        $add('PATCH', '/api/shipments/{shipment}/eta', $staffOnly, ['estimated_arrival_at' => '2030-01-01T00:00:00Z', 'reason' => 'x']);
        $add('PATCH', '/api/shipments/{shipment}', $staffOnly, ['cargo_type' => 'Hacked']);
        $add('POST', '/api/shipments/{shipment}/exceptions', $staffOnly, ['type' => 'CUSTOMS_HOLD', 'severity' => 'LOW', 'description' => 'x']);
        $add('POST', '/api/shipments', $staffOnly, []);
        $add('DELETE', '/api/shipments/{shipment}', $staffOnly + ['operator' => 403]);

        $master = ['guest' => 401, 'other' => 403, 'owner' => 403, 'operator' => 200, 'admin' => 200];

        foreach (['/api/carriers', '/api/locations', '/api/scenarios'] as $uri) {
            $add('GET', $uri, $master);
        }

        $adminOnly = ['guest' => 401, 'other' => 403, 'owner' => 403, 'operator' => 403];

        $add('POST', '/api/carriers', $adminOnly, ['name' => 'x', 'code' => 'x', 'mode' => 'sea', 'is_active' => true]);
        $add('POST', '/api/locations', $adminOnly, []);
        $add('PUT', '/api/scenarios/{scenario}', $adminOnly, []);
        $add('GET', '/api/geocode?q=abc', $adminOnly);

        $add('GET', '/api/notifications', ['guest' => 401]);
        $add('POST', '/api/notifications/read-all', ['guest' => 401]);

        return $cases;
    }

    #[DataProvider('matrix')]
    public function test_endpoint_access_by_role(string $method, string $uri, ?array $payload, string $role, int $status): void
    {
        $this->prepareExternalApis();
        $this->fakeWeather();

        $owner = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $owner->id]);
        $scenario = Scenario::factory()->create();

        $user = match ($role) {
            'guest' => null,
            'owner' => $owner,
            'other' => User::factory()->create(),
            'operator' => User::factory()->operator()->create(),
            'admin' => User::factory()->admin()->create(),
        };

        if ($user) {
            Sanctum::actingAs($user);
        }

        $uri = str_replace(['{shipment}', '{scenario}'], [$shipment->id, $scenario->id], $uri);

        $response = $this->json($method, $uri, $payload ?? []);

        $this->assertSame($status, $response->getStatusCode(), "{$method} {$uri} as {$role}: ".$response->getContent());
    }

    public function test_web_audit_log_and_scenario_editing_are_restricted(): void
    {
        $scenario = Scenario::factory()->create();

        foreach ([User::factory()->create(), User::factory()->operator()->create()] as $user) {
            $this->actingAs($user)->get(route('audit.index'))->assertForbidden();
            $this->actingAs($user)->get(route('scenarios.edit', $scenario))->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())->get(route('audit.index'))->assertOk();
    }

    public function test_guests_are_redirected_from_every_web_page(): void
    {
        $shipment = Shipment::factory()->create();

        foreach ([
            route('dashboard'), route('shipments.index'), route('shipments.show', $shipment), route('map.index'),
            route('notifications.index'), route('audit.index'), route('carriers.index'), route('locations.index'), route('scenarios.index'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_customer_cannot_touch_another_customers_shipment_on_the_web(): void
    {
        $other = Shipment::factory()->create();
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('shipments.show', $other))->assertForbidden();
        $this->actingAs($customer)->get(route('shipments.edit', $other))->assertForbidden();
        $this->actingAs($customer)->delete(route('shipments.destroy', $other))->assertForbidden();
        $this->actingAs($customer)->get(route('shipments.weather', $other))->assertForbidden();
        $this->actingAs($customer)->post(route('shipments.exceptions.store', $other), ['type' => 'CUSTOMS_HOLD', 'severity' => 'LOW', 'description' => 'x'])->assertForbidden();
        $this->actingAs($customer)->patch(route('shipments.eta.update', $other), ['estimated_arrival_at' => '2030-01-01', 'reason' => 'x'])->assertForbidden();
    }
}
