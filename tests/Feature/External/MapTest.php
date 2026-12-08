<?php

namespace Tests\Feature\External;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\MapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MapTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipment_map_payload_orders_the_path_and_exposes_current_position(): void
    {
        $shipment = Shipment::factory()->create();
        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'latitude' => 2.0, 'longitude' => 104.0, 'occurred_at' => now()->subHours(5), 'location_name' => 'First']);
        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'latitude' => 3.0, 'longitude' => 105.0, 'occurred_at' => now()->subHours(1), 'location_name' => 'Latest']);
        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'latitude' => null, 'longitude' => null, 'occurred_at' => now()->subMinutes(10)]);

        $payload = app(MapService::class)->shipment($shipment);

        $this->assertCount(2, $payload['path']);
        $this->assertSame('First', $payload['path'][0]['label']);
        $this->assertSame('Latest', $payload['current']['label']);
        $this->assertSame(3.0, $payload['current']['latitude']);
        $this->assertSame((float) $shipment->origin->latitude, $payload['origin']['latitude']);
    }

    public function test_shipment_without_tracking_has_no_current_position(): void
    {
        $payload = app(MapService::class)->shipment(Shipment::factory()->create());

        $this->assertSame([], $payload['path']);
        $this->assertNull($payload['current']);
    }

    public function test_fleet_map_shows_only_active_shipments_visible_to_the_user(): void
    {
        $customer = User::factory()->create();
        $mine = Shipment::factory()->create(['customer_id' => $customer->id]);
        $delivered = Shipment::factory()->status(ShipmentStatus::Delivered)->create(['customer_id' => $customer->id]);
        $other = Shipment::factory()->create();

        $this->actingAs($customer)
            ->get(route('map.index'))
            ->assertOk()
            ->assertSee($mine->shipment_number)
            ->assertDontSee($delivered->shipment_number)
            ->assertDontSee($other->shipment_number);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('map.index'))
            ->assertOk()
            ->assertSee($mine->shipment_number)
            ->assertSee($other->shipment_number);
    }

    public function test_fleet_marker_uses_latest_tracked_position_or_falls_back_to_origin(): void
    {
        $tracked = Shipment::factory()->create();
        $untracked = Shipment::factory()->create();
        TrackingEvent::factory()->create(['shipment_id' => $tracked->id, 'latitude' => 4.5, 'longitude' => 100.5, 'occurred_at' => now()->subHour()]);

        $markers = collect(app(MapService::class)->fleet(User::factory()->admin()->create()))->keyBy('id');

        $this->assertTrue($markers[$tracked->id]['tracked']);
        $this->assertSame(4.5, $markers[$tracked->id]['latitude']);
        $this->assertFalse($markers[$untracked->id]['tracked']);
        $this->assertSame((float) $untracked->origin->latitude, $markers[$untracked->id]['latitude']);
    }

    public function test_fleet_map_requires_authentication(): void
    {
        $this->get(route('map.index'))->assertRedirect(route('login'));
    }

    public function test_api_map_endpoint(): void
    {
        $customer = User::factory()->create();
        $own = Shipment::factory()->create(['customer_id' => $customer->id]);
        $other = Shipment::factory()->create();
        Sanctum::actingAs($customer);

        $this->getJson("/api/shipments/{$own->id}/map")
            ->assertOk()
            ->assertJsonStructure(['data' => ['shipment_number', 'status', 'origin' => ['latitude', 'longitude'], 'destination', 'path', 'current']]);
        $this->getJson("/api/shipments/{$other->id}/map")->assertStatus(403);
    }
}
