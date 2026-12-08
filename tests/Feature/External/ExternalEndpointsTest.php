<?php

namespace Tests\Feature\External;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FakesExternalApis;
use Tests\TestCase;

class ExternalEndpointsTest extends TestCase
{
    use RefreshDatabase;
    use FakesExternalApis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareExternalApis();
    }

    public function test_admin_can_geocode_from_the_location_form(): void
    {
        $this->fakeGeocoding();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('locations.geocode', ['q' => 'Surabaya']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Surabaya');
    }

    public function test_geocode_requires_permission_and_valid_query(): void
    {
        $this->actingAs(User::factory()->operator()->create())
            ->getJson(route('locations.geocode', ['q' => 'Surabaya']))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('locations.geocode', ['q' => 'ab']))
            ->assertStatus(422);

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('locations.geocode'))
            ->assertStatus(422);
    }

    public function test_geocode_reports_503_when_the_provider_is_down(): void
    {
        $this->fakeTimeout();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('locations.geocode', ['q' => 'Surabaya']))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Geocoding service is temporarily unavailable.');
    }

    public function test_weather_uses_the_latest_tracked_position(): void
    {
        $this->fakeWeather();
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();
        TrackingEvent::factory()->create([
            'shipment_id' => $shipment->id,
            'latitude' => 1.5,
            'longitude' => 103.8,
            'location_name' => 'Johor Strait',
            'occurred_at' => now()->subHour(),
        ]);

        $this->actingAs($operator)
            ->getJson(route('shipments.weather', $shipment))
            ->assertOk()
            ->assertJsonPath('data.location.source', 'tracking')
            ->assertJsonPath('data.location.name', 'Johor Strait')
            ->assertJsonPath('data.weather.condition', 'Partly cloudy');

        Http::assertSent(fn ($request) => abs((float) $request['latitude'] - 1.5) < 0.006 && abs((float) $request['longitude'] - 103.8) < 0.006);
    }

    public function test_weather_falls_back_to_the_origin_without_tracking(): void
    {
        $this->fakeWeather();
        $shipment = Shipment::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('shipments.weather', $shipment))
            ->assertOk()
            ->assertJsonPath('data.location.source', 'origin')
            ->assertJsonPath('data.location.name', $shipment->origin->name);
    }

    public function test_customer_cannot_read_weather_of_another_customers_shipment(): void
    {
        $this->fakeWeather();
        $customer = User::factory()->create();
        $own = Shipment::factory()->create(['customer_id' => $customer->id]);
        $other = Shipment::factory()->create();

        $this->actingAs($customer)->getJson(route('shipments.weather', $own))->assertOk();
        $this->actingAs($customer)->getJson(route('shipments.weather', $other))->assertForbidden();
    }

    public function test_weather_reports_503_and_shipment_page_still_renders(): void
    {
        $this->fakeTimeout();
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($admin)
            ->getJson(route('shipments.weather', $shipment))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Weather service is temporarily unavailable.');

        $this->actingAs($admin)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Route map')
            ->assertSee('shipment-map', false);
    }

    public function test_location_form_includes_the_search_box(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('locations.create'))
            ->assertOk()
            ->assertSee('Find coordinates');
    }

    public function test_api_weather_and_geocode(): void
    {
        $this->fakeWeather();
        $this->fakeGeocoding();
        $shipment = Shipment::factory()->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertOk()->assertJsonStructure(['data' => ['location', 'weather']]);
        $this->getJson('/api/geocode?q=Surabaya')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_api_returns_json_503_on_provider_failure(): void
    {
        $this->fakeTimeout();
        $shipment = Shipment::factory()->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_api_geocode_is_forbidden_for_operator_and_requires_token(): void
    {
        $this->getJson('/api/geocode?q=Surabaya')->assertStatus(401);

        Sanctum::actingAs(User::factory()->operator()->create());
        $this->getJson('/api/geocode?q=Surabaya')->assertStatus(403);
    }

    public function test_external_endpoints_are_rate_limited(): void
    {
        $this->fakeGeocoding();
        $admin = User::factory()->admin()->create();

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($admin)->getJson(route('locations.geocode', ['q' => 'Surabaya']))->assertOk();
        }

        $this->actingAs($admin)->getJson(route('locations.geocode', ['q' => 'Surabaya']))->assertStatus(429);
    }
}
