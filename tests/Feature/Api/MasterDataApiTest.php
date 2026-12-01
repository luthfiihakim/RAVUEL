<?php

namespace Tests\Feature\Api;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MasterDataApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_carrier_and_filters(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/carriers', [
            'name' => 'Test Line', 'code' => 'tst', 'mode' => 'sea', 'is_active' => true,
        ])->assertCreated()->assertJsonPath('data.code', 'TST');

        $this->getJson('/api/carriers?mode=sea&search=Test')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/carriers?mode=rocket')->assertStatus(422);
    }

    public function test_operator_can_read_but_not_write_carriers(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        Carrier::factory()->create();

        $this->getJson('/api/carriers')->assertOk();
        $this->postJson('/api/carriers', ['name' => 'x', 'code' => 'x', 'mode' => 'sea', 'is_active' => true])->assertStatus(403);
    }

    public function test_customer_cannot_read_master_data(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/carriers')->assertStatus(403);
        $this->getJson('/api/locations')->assertStatus(403);
        $this->getJson('/api/scenarios')->assertStatus(403);
    }

    public function test_admin_creates_location(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/locations', [
            'name' => 'Test Port', 'code' => 'tpt', 'type' => 'port', 'city' => 'Surabaya',
            'country' => 'Indonesia', 'latitude' => -7.2, 'longitude' => 112.7,
        ])->assertCreated()->assertJsonPath('data.latitude', -7.2);

        $this->getJson('/api/locations?type=port')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/locations', ['latitude' => 100])->assertStatus(422);
    }

    public function test_admin_updates_scenario_and_reevaluates(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $scenario = Scenario::factory()->create();

        $this->putJson("/api/scenarios/{$scenario->id}", [
            'name' => $scenario->name,
            'route_label' => $scenario->route_label,
            'delay_threshold_hours' => 30,
            'primary_exception_type' => 'WEATHER_DELAY',
            'kpi' => 'on_time_rate',
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.delay_threshold_hours', 30)
            ->assertJsonStructure(['meta' => ['shipments_reevaluated']]);
    }

    public function test_operator_cannot_update_scenario(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $scenario = Scenario::factory()->create();

        $this->putJson("/api/scenarios/{$scenario->id}", [])->assertStatus(403);
        $this->getJson('/api/scenarios')->assertOk();
    }
}
