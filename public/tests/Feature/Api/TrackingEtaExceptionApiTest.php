<?php

namespace Tests\Feature\Api;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingEtaExceptionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_adds_status_change_and_timeline_lists_it(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $shipment = Shipment::factory()->create();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'STATUS_CHANGE',
            'status' => 'BOOKED',
            'occurred_at' => now()->subMinute()->toIso8601String(),
            'description' => 'Booked',
        ])->assertCreated()->assertJsonPath('data.status_after', 'BOOKED');

        $this->assertSame(ShipmentStatus::Booked, $shipment->refresh()->current_status);
        $this->getJson("/api/shipments/{$shipment->id}/tracking")->assertOk()->assertJsonStructure(['data', 'current_location']);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $shipment = Shipment::factory()->create();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'STATUS_CHANGE',
            'status' => 'DELIVERED',
            'occurred_at' => now()->subMinute()->toIso8601String(),
        ])->assertStatus(422);
    }

    public function test_customer_cannot_add_tracking_but_can_read_own(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);
        Sanctum::actingAs($customer);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'CHECKPOINT',
            'occurred_at' => now()->subMinute()->toIso8601String(),
            'latitude' => 1, 'longitude' => 1,
        ])->assertStatus(403);
        $this->getJson("/api/shipments/{$shipment->id}/tracking")->assertOk();
    }

    public function test_eta_update_recomputes_delay(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $shipment = Shipment::factory()->create();

        $this->patchJson("/api/shipments/{$shipment->id}/eta", [
            'estimated_arrival_at' => $shipment->expected_arrival_at->copy()->addHours(8)->toIso8601String(),
            'reason' => 'Port congestion',
        ])->assertOk()
            ->assertJsonPath('data.is_delayed', true)
            ->assertJsonPath('data.delay_minutes', 480)
            ->assertJsonPath('data.eta.is_delayed', true);
    }

    public function test_eta_update_requires_reason(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $shipment = Shipment::factory()->create();

        $this->patchJson("/api/shipments/{$shipment->id}/eta", [
            'estimated_arrival_at' => now()->addDays(30)->toIso8601String(),
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['reason']]);
    }

    public function test_exception_lifecycle(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $shipment = Shipment::factory()->create();

        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Held.',
        ])->assertCreated()->assertJsonPath('data.status', 'OPEN')->json('data.id');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED'])->assertStatus(422);
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED', 'resolution_notes' => 'Cleared.'])
            ->assertOk()->assertJsonPath('data.status', 'RESOLVED');
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'INVESTIGATING'])->assertStatus(403);

        $this->getJson("/api/shipments/{$shipment->id}/exceptions")->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame(1, ShipmentException::count());
    }

    public function test_customer_cannot_open_exception(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);
        Sanctum::actingAs($customer);

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'LOW', 'description' => 'x',
        ])->assertStatus(403);
    }
}
