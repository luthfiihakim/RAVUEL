<?php

namespace Tests\Feature\Step9;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function scenarioRow(array $summary, string $code): array
    {
        return collect($summary['scenarios'])->firstWhere('code', $code);
    }

    public function test_scenario_kpis_are_computed_correctly(): void
    {
        $admin = User::factory()->admin()->create();
        $scenario = Scenario::factory()->create(['code' => 'AAA']);

        Shipment::factory()->count(2)->status(ShipmentStatus::Delivered)->create(['scenario_id' => $scenario->id, 'is_delayed' => false, 'delay_minutes' => 0]);
        Shipment::factory()->status(ShipmentStatus::Delivered)->create(['scenario_id' => $scenario->id, 'is_delayed' => true, 'delay_minutes' => 120]);
        $late = Shipment::factory()->status(ShipmentStatus::InTransit)->create(['scenario_id' => $scenario->id, 'is_delayed' => true, 'delay_minutes' => 600]);
        Shipment::factory()->status(ShipmentStatus::Cancelled)->create(['scenario_id' => $scenario->id]);

        foreach ([60, 180] as $minutes) {
            ShipmentException::factory()->create([
                'shipment_id' => $late->id,
                'status' => ExceptionStatus::Resolved,
                'detected_at' => now()->subHours(10),
                'resolved_at' => now()->subHours(10)->addMinutes($minutes),
                'resolved_by' => $admin->id,
            ]);
        }

        $summary = app(DashboardService::class)->summary($admin);
        $row = $this->scenarioRow($summary, 'AAA');

        $this->assertSame(5, $row['total']);
        $this->assertSame(3, $row['delivered']);
        $this->assertSame(2, $row['delayed']);
        $this->assertSame(66.7, $row['on_time_rate']);
        $this->assertSame(360, $row['avg_delay_minutes']);
        $this->assertSame('6 h 00 min', $row['avg_delay_human']);
        $this->assertSame(120, $row['avg_resolution_minutes']);
        $this->assertSame('2 h 00 min', $row['avg_resolution_human']);
        $this->assertSame(1, $summary['kpis']['delayed_active']);
        $this->assertSame(3, $summary['kpis']['delivered']);
        $this->assertSame(66.7, $summary['kpis']['on_time_rate']);
    }

    public function test_rates_are_null_without_data(): void
    {
        $admin = User::factory()->admin()->create();
        Scenario::factory()->create(['code' => 'EEE']);

        $summary = app(DashboardService::class)->summary($admin);
        $row = $this->scenarioRow($summary, 'EEE');

        $this->assertNull($row['on_time_rate']);
        $this->assertNull($row['avg_delay_minutes']);
        $this->assertNull($row['avg_resolution_minutes']);
        $this->assertNull($summary['kpis']['on_time_rate']);
        $this->assertSame(0, $summary['kpis']['total']);
    }

    public function test_open_exceptions_and_charts(): void
    {
        $admin = User::factory()->admin()->create();
        ShipmentException::factory()->create();
        ShipmentException::factory()->status(ExceptionStatus::Investigating)->create();
        ShipmentException::factory()->status(ExceptionStatus::Resolved)->create(['detected_at' => now()->subHours(3), 'resolved_at' => now()]);

        $summary = app(DashboardService::class)->summary($admin);

        $this->assertSame(2, $summary['kpis']['open_exceptions']);
        $this->assertSame(3, array_sum($summary['charts']['exceptions']['values']));
        $this->assertCount(6, $summary['charts']['status']['labels']);
        $this->assertCount(6, $summary['charts']['monthly']['labels']);
        $this->assertSame(3, array_sum($summary['charts']['monthly']['values']));
    }

    public function test_customer_summary_is_limited_to_own_shipments(): void
    {
        $customer = User::factory()->create();
        $mine = Scenario::factory()->create(['code' => 'MIN']);
        $other = Scenario::factory()->create(['code' => 'OTH']);
        Shipment::factory()->count(2)->create(['customer_id' => $customer->id, 'scenario_id' => $mine->id]);
        Shipment::factory()->count(3)->create(['scenario_id' => $other->id]);

        $summary = app(DashboardService::class)->summary($customer);

        $this->assertSame(2, $summary['kpis']['total']);
        $this->assertSame(['MIN'], collect($summary['scenarios'])->pluck('code')->all());
    }

    public function test_dashboard_page_renders_for_each_role(): void
    {
        $scenario = Scenario::factory()->create(['code' => 'ZZZ', 'name' => 'Zulu route']);
        $customer = User::factory()->create();
        Shipment::factory()->create(['customer_id' => $customer->id, 'scenario_id' => $scenario->id, 'is_delayed' => true, 'delay_minutes' => 90, 'delay_severity' => 'LOW']);

        foreach ([User::factory()->admin()->create(), User::factory()->operator()->create(), $customer] as $user) {
            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('chart-status', false)
                ->assertSee('Scenario KPIs')
                ->assertSee('Zulu route');
        }
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
