<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private function eventPayload(array $override = []): array
    {
        return array_merge([
            'event_type' => 'STATUS_CHANGE',
            'status' => 'BOOKED',
            'occurred_at' => now()->subHour()->format('Y-m-d H:i'),
            'description' => 'Booking confirmed.',
        ], $override);
    }

    private function shipmentPayload(): array
    {
        return [
            'customer_id' => User::factory()->create()->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'scenario_id' => Scenario::factory()->create()->id,
            'origin_location_id' => Location::factory()->create()->id,
            'destination_location_id' => Location::factory()->create()->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 1500,
            'volume_cbm' => 12,
            'expected_departure_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'expected_arrival_at' => now()->addDays(20)->format('Y-m-d H:i'),
            'items' => [['description' => 'Laptops', 'quantity' => 10]],
        ];
    }

    public function test_creating_a_shipment_records_the_initial_event(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)->post('/shipments', $this->shipmentPayload())->assertRedirect();

        $shipment = Shipment::firstOrFail();
        $event = $shipment->trackingEvents()->firstOrFail();

        $this->assertCount(1, $shipment->trackingEvents);
        $this->assertSame(TrackingEventType::StatusChange, $event->event_type);
        $this->assertSame(ShipmentStatus::Created, $event->status_after);
        $this->assertSame($shipment->origin_location_id, $event->location_id);
        $this->assertNotNull($event->latitude);
    }

    public function test_operator_can_add_a_status_change(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload())
            ->assertRedirect();

        $shipment->refresh();
        $event = $shipment->trackingEvents()->firstOrFail();

        $this->assertSame(ShipmentStatus::Booked, $shipment->current_status);
        $this->assertSame(ShipmentStatus::Booked, $event->status_after);
        $this->assertSame($operator->id, $event->created_by);
        $this->assertFalse($event->is_exception);
    }

    public function test_full_lifecycle_reaches_delivered(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $i => $status) {
            $this->actingAs($operator)
                ->post(route('shipments.tracking.store', $shipment), $this->eventPayload([
                    'status' => $status,
                    'occurred_at' => now()->subHours(10 - $i)->format('Y-m-d H:i'),
                ]))
                ->assertSessionHasNoErrors();
        }

        $shipment->refresh();

        $this->assertSame(ShipmentStatus::Delivered, $shipment->current_status);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertCount(4, $shipment->trackingEvents);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload(['status' => 'DELIVERED']))
            ->assertSessionHasErrors('status');

        $this->assertSame(ShipmentStatus::Created, $shipment->fresh()->current_status);
        $this->assertCount(0, $shipment->trackingEvents);
    }

    public function test_status_cannot_go_backwards(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload(['status' => 'CREATED']))
            ->assertSessionHasErrors('status');

        $this->assertSame(ShipmentStatus::InTransit, $shipment->fresh()->current_status);
    }

    public function test_status_is_required_for_a_status_change(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload(['status' => null]))
            ->assertSessionHasErrors('status');
    }

    public function test_terminal_shipment_rejects_new_events_for_everyone(): void
    {
        $operator = User::factory()->operator()->create();
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->status(ShipmentStatus::Delivered)->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload())
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload())
            ->assertForbidden();

        $this->assertCount(0, $shipment->trackingEvents);
    }

    public function test_customer_cannot_add_events(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($customer)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload())
            ->assertForbidden();

        $this->assertCount(0, $shipment->trackingEvents);
    }

    public function test_guest_cannot_add_events(): void
    {
        $shipment = Shipment::factory()->create();

        $this->post(route('shipments.tracking.store', $shipment), $this->eventPayload())
            ->assertRedirect('/login');
    }

    public function test_event_cannot_be_earlier_than_the_latest_event(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        TrackingEvent::factory()->create([
            'shipment_id' => $shipment->id,
            'occurred_at' => now()->subHour(),
        ]);

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload([
                'occurred_at' => now()->subHours(3)->format('Y-m-d H:i'),
            ]))
            ->assertSessionHasErrors('occurred_at');

        $this->assertCount(1, $shipment->trackingEvents);
    }

    public function test_event_cannot_be_in_the_future(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload([
                'occurred_at' => now()->addHours(2)->format('Y-m-d H:i'),
            ]))
            ->assertSessionHasErrors('occurred_at');
    }

    public function test_exception_event_type_cannot_be_submitted_manually(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload(['event_type' => 'EXCEPTION']))
            ->assertSessionHasErrors('event_type');
    }

    public function test_checkpoint_requires_a_location(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload([
                'event_type' => 'CHECKPOINT',
                'status' => null,
            ]))
            ->assertSessionHasErrors('location_id');
    }

    public function test_checkpoint_with_known_location_copies_its_coordinates_and_keeps_status(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->create();
        $location = Location::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload([
                'event_type' => 'CHECKPOINT',
                'status' => null,
                'location_id' => $location->id,
            ]))
            ->assertSessionHasNoErrors();

        $event = $shipment->trackingEvents()->firstOrFail();

        $this->assertSame(ShipmentStatus::InTransit, $shipment->fresh()->current_status);
        $this->assertSame($location->name, $event->location_name);
        $this->assertEquals((float) $location->latitude, (float) $event->latitude);
        $this->assertEquals((float) $location->longitude, (float) $event->longitude);
    }

    public function test_checkpoint_with_coordinates_only_is_accepted(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload([
                'event_type' => 'CHECKPOINT',
                'status' => null,
                'latitude' => 1.5,
                'longitude' => 104.2,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertEquals(1.5, (float) $shipment->trackingEvents()->firstOrFail()->latitude);
    }

    public function test_latitude_and_longitude_must_be_given_together(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->create();

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), $this->eventPayload([
                'event_type' => 'CHECKPOINT',
                'status' => null,
                'latitude' => 1.5,
            ]))
            ->assertSessionHasErrors('longitude');
    }

    public function test_tracking_events_are_immutable(): void
    {
        $event = TrackingEvent::factory()->create();

        $this->expectException(LogicException::class);

        $event->update(['description' => 'Tampered']);
    }

    public function test_tracking_events_cannot_be_deleted(): void
    {
        $event = TrackingEvent::factory()->create();

        $this->expectException(LogicException::class);

        $event->delete();
    }

    public function test_timeline_is_shown_in_chronological_order(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'occurred_at' => now()->subHours(1), 'description' => 'Third event']);
        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'occurred_at' => now()->subHours(5), 'description' => 'First event']);
        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'occurred_at' => now()->subHours(3), 'description' => 'Second event']);

        $this->actingAs($operator)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSeeInOrder(['First event', 'Second event', 'Third event']);
    }

    public function test_customer_sees_timeline_of_own_shipment_without_the_form(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($customer)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Tracking timeline')
            ->assertDontSee('Add tracking event');
    }

    public function test_operator_sees_the_tracking_form(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Add tracking event');
    }

    public function test_current_location_is_the_latest_event_with_coordinates(): void
    {
        $shipment = Shipment::factory()->create();

        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'occurred_at' => now()->subHours(5), 'latitude' => 1.0, 'longitude' => 100.0]);
        $latestLocated = TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'occurred_at' => now()->subHours(3), 'latitude' => 2.0, 'longitude' => 101.0]);
        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'occurred_at' => now()->subHour(), 'latitude' => null, 'longitude' => null]);

        $this->assertSame($latestLocated->id, $shipment->currentLocationEvent()->id);
    }

    public function test_current_location_is_null_without_events(): void
    {
        $this->assertNull(Shipment::factory()->create()->currentLocationEvent());
    }
}
