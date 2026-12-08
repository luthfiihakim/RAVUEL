<?php

namespace Tests\Feature;

use App\Enums\Severity;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScenarioTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Southeast Asia to Europe',
            'route_label' => 'Southeast Asia → Europe',
            'delay_threshold_hours' => 8,
            'primary_exception_type' => 'CUSTOMS_HOLD',
            'kpi' => 'on_time_rate',
            'is_active' => 1,
        ], $override);
    }

    public function test_customer_cannot_view_scenarios(): void
    {
        $this->actingAs(User::factory()->create())->get('/scenarios')->assertForbidden();
    }

    public function test_operator_can_view_but_not_edit_scenarios(): void
    {
        $operator = User::factory()->operator()->create();
        $scenario = Scenario::factory()->create();

        $this->actingAs($operator)->get('/scenarios')->assertOk();
        $this->actingAs($operator)->get(route('scenarios.edit', $scenario))->assertForbidden();
        $this->actingAs($operator)->put(route('scenarios.update', $scenario), $this->payload())->assertForbidden();
    }

    public function test_admin_can_update_the_delay_threshold(): void
    {
        $admin = User::factory()->admin()->create();
        $scenario = Scenario::factory()->create(['delay_threshold_hours' => 12]);

        $this->actingAs($admin)
            ->put(route('scenarios.update', $scenario), $this->payload(['delay_threshold_hours' => 18]))
            ->assertRedirect(route('scenarios.index'));

        $this->assertSame(18, $scenario->fresh()->delay_threshold_hours);
    }

    public function test_changing_the_threshold_re_evaluates_existing_shipments(): void
    {
        $admin = User::factory()->admin()->create();
        $scenario = Scenario::factory()->create(['delay_threshold_hours' => 12]);
        $expected = now()->startOfMinute()->addDays(10);

        $shipment = Shipment::factory()->create([
            'scenario_id' => $scenario->id,
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(10),
            'is_delayed' => true,
            'delay_minutes' => 600,
            'delay_severity' => Severity::Medium,
        ]);

        $this->actingAs($admin)
            ->put(route('scenarios.update', $scenario), $this->payload(['delay_threshold_hours' => 8]))
            ->assertSessionHasNoErrors();

        $this->assertSame(Severity::High, $shipment->fresh()->delay_severity);

        $this->actingAs($admin)
            ->put(route('scenarios.update', $scenario), $this->payload(['delay_threshold_hours' => 24]))
            ->assertSessionHasNoErrors();

        $this->assertSame(Severity::Medium, $shipment->fresh()->delay_severity);
    }

    public function test_threshold_must_be_a_positive_integer(): void
    {
        $admin = User::factory()->admin()->create();
        $scenario = Scenario::factory()->create();

        $this->actingAs($admin)
            ->put(route('scenarios.update', $scenario), $this->payload(['delay_threshold_hours' => 0]))
            ->assertSessionHasErrors('delay_threshold_hours');

        $this->actingAs($admin)
            ->put(route('scenarios.update', $scenario), $this->payload(['delay_threshold_hours' => 'abc']))
            ->assertSessionHasErrors('delay_threshold_hours');
    }

    public function test_exception_type_and_kpi_must_be_valid(): void
    {
        $admin = User::factory()->admin()->create();
        $scenario = Scenario::factory()->create();

        $this->actingAs($admin)
            ->put(route('scenarios.update', $scenario), $this->payload(['primary_exception_type' => 'NOPE', 'kpi' => 'nope']))
            ->assertSessionHasErrors(['primary_exception_type', 'kpi']);
    }
}
