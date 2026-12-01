<?php

namespace Tests\Feature\Step9;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentSearchFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function ids(array $query, ?User $user = null): array
    {
        $response = $this->actingAs($user ?? $this->admin)->get(route('shipments.index', $query))->assertOk();

        return collect($response->viewData('shipments')->items())->pluck('id')->all();
    }

    public function test_search_matches_number_cargo_and_customer(): void
    {
        $byNumber = Shipment::factory()->create(['shipment_number' => 'CT-SEARCH-001']);
        $byCargo = Shipment::factory()->create(['cargo_type' => 'Zebra crossing paint']);
        $customer = User::factory()->create(['name' => 'Quixote Traders']);
        $byCustomer = Shipment::factory()->create(['customer_id' => $customer->id]);
        Shipment::factory()->count(2)->create();

        $this->assertSame([$byNumber->id], $this->ids(['search' => 'SEARCH-001']));
        $this->assertSame([$byCargo->id], $this->ids(['search' => 'zebra']));
        $this->assertSame([$byCustomer->id], $this->ids(['search' => 'Quixote']));
    }

    public function test_search_treats_wildcards_literally(): void
    {
        Shipment::factory()->count(2)->create();

        $this->assertSame([], $this->ids(['search' => '%']));
        $this->assertSame([], $this->ids(['search' => '_']));
    }

    public function test_filters_by_status_delay_carrier_scenario_and_dates(): void
    {
        $carrier = Carrier::factory()->create();
        $scenario = Scenario::factory()->create();
        $target = Shipment::factory()->status(ShipmentStatus::Booked)->create([
            'carrier_id' => $carrier->id,
            'scenario_id' => $scenario->id,
            'is_delayed' => true,
            'delay_minutes' => 60,
            'delay_severity' => 'LOW',
            'expected_arrival_at' => now()->addDays(10),
            'estimated_arrival_at' => now()->addDays(10),
        ]);
        Shipment::factory()->count(2)->create();

        $this->assertSame([$target->id], $this->ids(['status' => 'BOOKED']));
        $this->assertSame([$target->id], $this->ids(['is_delayed' => '1']));
        $this->assertCount(2, $this->ids(['is_delayed' => '0']));
        $this->assertSame([$target->id], $this->ids(['carrier_id' => $carrier->id]));
        $this->assertSame([$target->id], $this->ids(['scenario_id' => $scenario->id]));
        $this->assertSame([$target->id], $this->ids(['date_from' => now()->addDays(9)->toDateString(), 'date_to' => now()->addDays(11)->toDateString()]));
        $this->assertSame([], $this->ids(['status' => 'BOOKED', 'is_delayed' => '0']));
    }

    public function test_sorting(): void
    {
        $b = Shipment::factory()->create(['shipment_number' => 'CT-B']);
        $a = Shipment::factory()->create(['shipment_number' => 'CT-A']);
        $c = Shipment::factory()->create(['shipment_number' => 'CT-C']);

        $this->assertSame([$a->id, $b->id, $c->id], $this->ids(['sort' => 'shipment_number']));
        $this->assertSame([$c->id, $b->id, $a->id], $this->ids(['sort' => '-shipment_number']));
    }

    public function test_pagination_keeps_filters(): void
    {
        Shipment::factory()->count(12)->create();

        $response = $this->actingAs($this->admin)->get(route('shipments.index', ['status' => 'CREATED', 'per_page' => 10]))->assertOk();

        $this->assertCount(10, $response->viewData('shipments')->items());
        $this->assertSame(12, $response->viewData('shipments')->total());
        $response->assertSee('status=CREATED', false);

        $page2 = $this->actingAs($this->admin)->get(route('shipments.index', ['status' => 'CREATED', 'per_page' => 10, 'page' => 2]))->assertOk();
        $this->assertCount(2, $page2->viewData('shipments')->items());
    }

    public function test_empty_filter_fields_are_ignored(): void
    {
        Shipment::factory()->count(2)->create();

        $this->assertCount(2, $this->ids(['search' => '', 'status' => '', 'is_delayed' => '', 'carrier_id' => '', 'per_page' => '', 'sort' => '']));
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->admin)->get(route('shipments.index', ['status' => 'NOPE']))->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->get(route('shipments.index', ['sort' => 'password']))->assertSessionHasErrors('sort');
        $this->actingAs($this->admin)->get(route('shipments.index', ['per_page' => 5000]))->assertSessionHasErrors('per_page');
        $this->actingAs($this->admin)->get(route('shipments.index', ['date_from' => '2026-12-31', 'date_to' => '2026-01-01']))->assertSessionHasErrors('date_to');
    }

    public function test_customer_search_never_leaks_other_customers_shipments(): void
    {
        $customer = User::factory()->create();
        $mine = Shipment::factory()->create(['customer_id' => $customer->id, 'cargo_type' => 'Shared cargo']);
        Shipment::factory()->create(['cargo_type' => 'Shared cargo']);

        $this->assertSame([$mine->id], $this->ids(['search' => 'Shared cargo'], $customer));
    }

    public function test_filter_form_is_rendered_with_selected_values(): void
    {
        Shipment::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('shipments.index', ['search' => 'abc', 'status' => 'BOOKED']))
            ->assertOk()
            ->assertSee('value="abc"', false)
            ->assertSee('Reset');
    }

    public function test_api_search_uses_the_same_rules(): void
    {
        $target = Shipment::factory()->create(['cargo_type' => 'Quartz slabs']);
        Shipment::factory()->count(2)->create();
        \Laravel\Sanctum\Sanctum::actingAs($this->admin);

        $this->getJson('/api/shipments?search=quartz')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $target->id);
        $this->getJson('/api/shipments?per_page=')->assertOk();
    }
}
