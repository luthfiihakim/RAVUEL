<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExceptionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Held for inspection.',
        ], $override);
    }

    public function test_operator_can_open_an_exception(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.exceptions.store', $shipment), $this->payload())
            ->assertRedirect();

        $exception = $shipment->exceptions()->firstOrFail();

        $this->assertSame(ExceptionType::CustomsHold, $exception->type);
        $this->assertSame(Severity::High, $exception->severity);
        $this->assertSame(ExceptionStatus::Open, $exception->status);
        $this->assertSame($operator->id, $exception->reported_by);
        $this->assertNotNull($exception->detected_at);
        $this->assertNull($exception->resolved_at);
    }

    public function test_opening_an_exception_adds_a_flagged_timeline_event(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.exceptions.store', $shipment), $this->payload());

        $event = $shipment->trackingEvents()->firstOrFail();

        $this->assertSame(TrackingEventType::Exception, $event->event_type);
        $this->assertTrue($event->is_exception);
        $this->assertSame($event->id, $shipment->exceptions()->firstOrFail()->tracking_event_id);
        $this->assertSame(ShipmentStatus::Created, $shipment->fresh()->current_status);
    }

    public function test_exception_can_be_opened_on_a_delivered_shipment(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->status(ShipmentStatus::Delivered)->create();

        $this->actingAs($operator)
            ->post(route('shipments.exceptions.store', $shipment), $this->payload(['type' => 'DAMAGED']))
            ->assertSessionHasNoErrors();

        $this->assertCount(1, $shipment->exceptions);
    }

    public function test_exception_cannot_be_opened_on_a_cancelled_shipment(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->status(ShipmentStatus::Cancelled)->create();

        $this->actingAs($operator)
            ->post(route('shipments.exceptions.store', $shipment), $this->payload())
            ->assertForbidden();
    }

    public function test_customer_cannot_open_an_exception(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($customer)
            ->post(route('shipments.exceptions.store', $shipment), $this->payload())
            ->assertForbidden();

        $this->assertCount(0, $shipment->exceptions);
    }

    public function test_guest_cannot_open_an_exception(): void
    {
        $shipment = Shipment::factory()->create();

        $this->post(route('shipments.exceptions.store', $shipment), $this->payload())
            ->assertRedirect('/login');
    }

    public function test_invalid_type_and_severity_are_rejected(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.exceptions.store', $shipment), $this->payload(['type' => 'NOPE', 'severity' => 'NOPE']))
            ->assertSessionHasErrors(['type', 'severity'], null, 'exception');
    }

    public function test_description_is_required(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->post(route('shipments.exceptions.store', $shipment), $this->payload(['description' => '']))
            ->assertSessionHasErrors('description', null, 'exception');
    }

    public function test_exception_moves_from_open_to_investigating_to_resolved(): void
    {
        $operator = User::factory()->operator()->create();
        $exception = ShipmentException::factory()->create();

        $this->actingAs($operator)
            ->patch(route('exceptions.update', $exception), ['status' => 'INVESTIGATING'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ExceptionStatus::Investigating, $exception->fresh()->status);

        $this->actingAs($operator)
            ->patch(route('exceptions.update', $exception), ['status' => 'RESOLVED', 'resolution_notes' => 'Customs released the cargo.'])
            ->assertSessionHasNoErrors();

        $exception->refresh();

        $this->assertSame(ExceptionStatus::Resolved, $exception->status);
        $this->assertNotNull($exception->resolved_at);
        $this->assertSame($operator->id, $exception->resolved_by);
        $this->assertSame('Customs released the cargo.', $exception->resolution_notes);
    }

    public function test_open_exception_can_be_resolved_directly(): void
    {
        $operator = User::factory()->operator()->create();
        $exception = ShipmentException::factory()->create();

        $this->actingAs($operator)
            ->patch(route('exceptions.update', $exception), ['status' => 'RESOLVED', 'resolution_notes' => 'False alarm.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ExceptionStatus::Resolved, $exception->fresh()->status);
    }

    public function test_resolution_notes_are_required_when_resolving(): void
    {
        $operator = User::factory()->operator()->create();
        $exception = ShipmentException::factory()->create();

        $this->actingAs($operator)
            ->patch(route('exceptions.update', $exception), ['status' => 'RESOLVED'])
            ->assertSessionHasErrors('resolution_notes', null, 'exception');

        $this->assertSame(ExceptionStatus::Open, $exception->fresh()->status);
        $this->assertNull($exception->fresh()->resolved_at);
    }

    public function test_exception_cannot_go_back_to_open(): void
    {
        $operator = User::factory()->operator()->create();
        $exception = ShipmentException::factory()->status(ExceptionStatus::Investigating)->create();

        $this->actingAs($operator)
            ->patch(route('exceptions.update', $exception), ['status' => 'OPEN'])
            ->assertSessionHasErrors('status', null, 'exception');

        $this->assertSame(ExceptionStatus::Investigating, $exception->fresh()->status);
    }

    public function test_resolved_exception_cannot_be_changed(): void
    {
        $operator = User::factory()->operator()->create();
        $exception = ShipmentException::factory()->status(ExceptionStatus::Resolved)->create();

        $this->actingAs($operator)
            ->patch(route('exceptions.update', $exception), ['status' => 'INVESTIGATING'])
            ->assertForbidden();
    }

    public function test_customer_cannot_update_an_exception(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);
        $exception = ShipmentException::factory()->create(['shipment_id' => $shipment->id]);

        $this->actingAs($customer)
            ->patch(route('exceptions.update', $exception), ['status' => 'INVESTIGATING'])
            ->assertForbidden();

        $this->assertSame(ExceptionStatus::Open, $exception->fresh()->status);
    }

    public function test_status_changes_are_recorded_in_the_timeline(): void
    {
        $operator = User::factory()->operator()->create();
        $exception = ShipmentException::factory()->create();

        $this->actingAs($operator)
            ->patch(route('exceptions.update', $exception), ['status' => 'INVESTIGATING']);

        $event = $exception->shipment->trackingEvents()->firstOrFail();

        $this->assertTrue($event->is_exception);
        $this->assertStringContainsString('Investigating', $event->description);
    }

    public function test_customer_sees_exceptions_of_own_shipment(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);
        ShipmentException::factory()->create(['shipment_id' => $shipment->id, 'description' => 'Pallet damaged at the port']);

        $this->actingAs($customer)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Pallet damaged at the port')
            ->assertDontSee('Open exception');
    }

    public function test_customer_cannot_see_exceptions_of_another_shipment(): void
    {
        $customer = User::factory()->create();
        $other = Shipment::factory()->create();
        ShipmentException::factory()->create(['shipment_id' => $other->id]);

        $this->actingAs($customer)->get(route('shipments.show', $other))->assertForbidden();
    }

    public function test_operator_sees_the_exception_form(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Open exception');
    }
}
