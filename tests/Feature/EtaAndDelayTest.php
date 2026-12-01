<?php

namespace Tests\Feature;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtaAndDelayTest extends TestCase
{
    use RefreshDatabase;

    private function shipmentWithThreshold(int $threshold, array $override = []): Shipment
    {
        $expected = now()->startOfMinute()->addDays(10);

        return Shipment::factory()->create(array_merge([
            'scenario_id' => Scenario::factory()->create(['delay_threshold_hours' => $threshold])->id,
            'expected_departure_at' => now()->startOfMinute()->addDay(),
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected,
        ], $override));
    }

    private function etaPayload(Shipment $shipment, int $shiftHours, array $override = []): array
    {
        return array_merge([
            'estimated_arrival_at' => $shipment->expected_arrival_at->copy()->addHours($shiftHours)->format('Y-m-d H:i'),
            'reason' => 'Port congestion at transshipment hub.',
        ], $override);
    }

    public function test_operator_updates_eta_and_delay_is_calculated(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(12);

        $this->actingAs($operator)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 10))
            ->assertRedirect();

        $shipment->refresh();

        $this->assertTrue($shipment->is_delayed);
        $this->assertSame(600, $shipment->delay_minutes);
        $this->assertSame(Severity::Medium, $shipment->delay_severity);
    }

    public function test_same_delay_is_high_under_a_stricter_threshold(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(8);

        $this->actingAs($operator)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 10));

        $this->assertSame(Severity::High, $shipment->fresh()->delay_severity);
    }

    public function test_small_delay_is_low(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(24);

        $this->actingAs($operator)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 3));

        $this->assertSame(Severity::Low, $shipment->fresh()->delay_severity);
    }

    public function test_earlier_eta_clears_the_delay(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(12);

        $this->actingAs($operator)->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 10));
        $this->actingAs($operator)->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, -2));

        $shipment->refresh();

        $this->assertFalse($shipment->is_delayed);
        $this->assertSame(0, $shipment->delay_minutes);
        $this->assertNull($shipment->delay_severity);
    }

    public function test_eta_change_is_recorded_in_the_timeline_with_its_reason(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(12);

        $this->actingAs($operator)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 10, ['reason' => 'Typhoon rerouting.']));

        $event = $shipment->trackingEvents()->firstOrFail();

        $this->assertSame(TrackingEventType::EtaUpdate, $event->event_type);
        $this->assertStringContainsString('Typhoon rerouting.', $event->description);
    }

    public function test_reason_is_required(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(12);

        $this->actingAs($operator)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 10, ['reason' => '']))
            ->assertSessionHasErrors('reason');
    }

    public function test_eta_must_be_after_expected_departure(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(12);

        $this->actingAs($operator)
            ->patch(route('shipments.eta.update', $shipment), [
                'estimated_arrival_at' => now()->format('Y-m-d H:i'),
                'reason' => 'Test',
            ])
            ->assertSessionHasErrors('estimated_arrival_at');
    }

    public function test_unchanged_eta_is_rejected(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(12);

        $this->actingAs($operator)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 0))
            ->assertSessionHasErrors('estimated_arrival_at');
    }

    public function test_customer_cannot_update_eta(): void
    {
        $customer = User::factory()->create();
        $shipment = $this->shipmentWithThreshold(12, ['customer_id' => $customer->id]);

        $this->actingAs($customer)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 10))
            ->assertForbidden();

        $this->assertFalse($shipment->fresh()->is_delayed);
    }

    public function test_eta_of_a_terminal_shipment_cannot_be_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = $this->shipmentWithThreshold(12, ['current_status' => ShipmentStatus::Delivered]);

        $this->actingAs($admin)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 10))
            ->assertForbidden();
    }

    public function test_late_delivery_uses_the_actual_delivery_time(): void
    {
        $operator = User::factory()->operator()->create();
        $base = now()->startOfMinute();
        $shipment = $this->shipmentWithThreshold(12, [
            'current_status' => ShipmentStatus::InTransit,
            'expected_departure_at' => $base->copy()->subDays(10),
            'expected_arrival_at' => $base->copy()->subHours(8),
            'estimated_arrival_at' => $base->copy()->subHours(8),
        ]);

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), [
                'event_type' => 'STATUS_CHANGE',
                'status' => 'DELIVERED',
                'occurred_at' => $base->copy()->subHour()->format('Y-m-d H:i'),
            ])
            ->assertSessionHasNoErrors();

        $shipment->refresh();

        $this->assertTrue($shipment->is_delayed);
        $this->assertSame(420, $shipment->delay_minutes);
        $this->assertSame(Severity::Medium, $shipment->delay_severity);
    }

    public function test_on_time_delivery_is_not_delayed(): void
    {
        $operator = User::factory()->operator()->create();
        $base = now()->startOfMinute();
        $shipment = $this->shipmentWithThreshold(12, [
            'current_status' => ShipmentStatus::InTransit,
            'expected_departure_at' => $base->copy()->subDays(5),
            'expected_arrival_at' => $base->copy()->addDay(),
            'estimated_arrival_at' => $base->copy()->addDay(),
        ]);

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), [
                'event_type' => 'STATUS_CHANGE',
                'status' => 'DELIVERED',
                'occurred_at' => $base->copy()->subHour()->format('Y-m-d H:i'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse($shipment->fresh()->is_delayed);
    }

    public function test_cancelling_a_shipment_clears_its_delay(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(12, [
            'current_status' => ShipmentStatus::Booked,
            'is_delayed' => true,
            'delay_minutes' => 900,
            'delay_severity' => Severity::High,
        ]);

        $this->actingAs($operator)
            ->post(route('shipments.tracking.store', $shipment), [
                'event_type' => 'STATUS_CHANGE',
                'status' => 'CANCELLED',
                'occurred_at' => now()->subMinute()->format('Y-m-d H:i'),
            ])
            ->assertSessionHasNoErrors();

        $shipment->refresh();

        $this->assertFalse($shipment->is_delayed);
        $this->assertNull($shipment->delay_severity);
    }

    public function test_show_page_explains_the_values_used(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = $this->shipmentWithThreshold(12);

        $this->actingAs($operator)
            ->patch(route('shipments.eta.update', $shipment), $this->etaPayload($shipment, 10));

        $this->actingAs($operator)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('10 h 00 min')
            ->assertSee('up to 12 h = MEDIUM', false);
    }
}
