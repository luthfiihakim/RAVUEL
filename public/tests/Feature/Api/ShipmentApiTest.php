<?php

namespace Tests\Feature\Api;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesPayloads;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayloads;

    public function test_operator_creates_shipment(): void
    {
        $operator = User::factory()->operator()->create();
        Sanctum::actingAs($operator);

        $response = $this->postJson('/api/shipments', $this->shipmentPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')
            ->assertJsonStructure(['data' => ['id', 'shipment_number', 'items', 'eta', 'current_location']]);

        $this->assertDatabaseHas('shipments', ['id' => $response->json('data.id'), 'created_by' => $operator->id]);
        $this->assertDatabaseCount('tracking_events', 1);
    }

    public function test_client_cannot_override_protected_fields(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $response = $this->postJson('/api/shipments', $this->shipmentPayload(null, [
            'shipment_number' => 'HACK-1',
            'current_status' => 'DELIVERED',
            'is_delayed' => true,
            'created_by' => 999,
        ]))->assertCreated();

        $this->assertNotSame('HACK-1', $response->json('data.shipment_number'));
        $this->assertSame('CREATED', $response->json('data.status'));
        $this->assertFalse($response->json('data.is_delayed'));
    }

    public function test_customer_cannot_create_shipment(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/shipments', $this->shipmentPayload())
            ->assertStatus(403)
            ->assertJsonPath('message', 'This action is unauthorized.');
    }

    public function test_validation_errors_are_json(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson('/api/shipments', [])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['customer_id', 'items']]);
    }

    public function test_customer_only_sees_own_shipments(): void
    {
        $customer = User::factory()->create();
        $mine = Shipment::factory()->create(['customer_id' => $customer->id]);
        $other = Shipment::factory()->create();
        Sanctum::actingAs($customer);

        $ids = collect($this->getJson('/api/shipments')->assertOk()->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
        $this->getJson("/api/shipments/{$other->id}")->assertStatus(403);
        $this->getJson("/api/shipments/{$mine->id}")->assertOk();
    }

    public function test_missing_shipment_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/shipments/99999')->assertStatus(404)->assertJsonPath('message', 'Resource not found.');
    }

    public function test_index_filters_search_sort_and_paginates(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        Shipment::factory()->count(3)->create(['is_delayed' => true, 'current_status' => ShipmentStatus::Booked]);
        $target = Shipment::factory()->create(['shipment_number' => 'CT-FIND-ME']);
        Shipment::factory()->count(2)->create();

        $this->getJson('/api/shipments?status=BOOKED')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/shipments?is_delayed=1')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/shipments?search=FIND-ME')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $target->id);
        $this->getJson('/api/shipments?per_page=2&sort=shipment_number')
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.per_page', 2)->assertJsonPath('meta.total', 6);
    }

    public function test_index_rejects_invalid_filters(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/shipments?status=NOPE')->assertStatus(422);
        $this->getJson('/api/shipments?sort=password')->assertStatus(422);
        $this->getJson('/api/shipments?per_page=1000')->assertStatus(422);
    }

    public function test_patch_updates_partial_fields(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $shipment = Shipment::factory()->create(['cargo_type' => 'Old']);

        $this->patchJson("/api/shipments/{$shipment->id}", ['cargo_type' => 'New'])
            ->assertOk()->assertJsonPath('data.cargo_type', 'New');
    }

    public function test_terminal_shipment_cannot_be_updated(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $shipment = Shipment::factory()->status(ShipmentStatus::Delivered)->create();

        $this->patchJson("/api/shipments/{$shipment->id}", ['cargo_type' => 'New'])->assertStatus(403);
    }

    public function test_only_admin_deletes(): void
    {
        $shipment = Shipment::factory()->create();

        Sanctum::actingAs(User::factory()->operator()->create());
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertStatus(403);

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertNoContent();
        $this->assertSoftDeleted($shipment);
    }
}
