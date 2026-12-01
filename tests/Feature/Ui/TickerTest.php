<?php

namespace Tests\Feature\Ui;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use App\Services\TickerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TickerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function texts(User $user): string
    {
        return collect(app(TickerService::class)->for($user))->pluck('text')->implode(' | ');
    }

    public function test_guest_pages_have_no_ticker(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('Live updates');
    }

    public function test_every_role_sees_the_ticker_and_coloured_menu_on_every_main_page(): void
    {
        $users = [
            User::factory()->admin()->create(),
            User::factory()->create(['role' => 'operator']),
            User::factory()->create(['role' => 'customer']),
        ];

        $pages = [
            route('dashboard'),
            route('shipments.index'),
            route('map.index'),
            route('notifications.index'),
            route('profile.edit'),
        ];

        foreach ($users as $user) {
            foreach ($pages as $page) {
                $this->actingAs($user)
                    ->get($page)
                    ->assertOk()
                    ->assertSee('aria-label="Live updates"', false)
                    ->assertSee('Welcome back')
                    ->assertSee('from-indigo-800', false);
            }
        }
    }

    public function test_customer_ticker_only_reflects_their_own_shipments(): void
    {
        $mine = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);

        Shipment::factory()->status(ShipmentStatus::InTransit)->create([
            'customer_id' => $mine->id,
            'shipment_number' => 'RV-MINE-0001',
            'is_delayed' => true,
            'delay_minutes' => 130,
        ]);
        Shipment::factory()->status(ShipmentStatus::InTransit)->create([
            'customer_id' => $other->id,
            'shipment_number' => 'RV-OTHER-0001',
            'is_delayed' => true,
            'delay_minutes' => 999,
        ]);

        $text = $this->texts($mine);

        $this->assertStringContainsString('You have 1 active shipment', $text);
        $this->assertStringContainsString('RV-MINE-0001', $text);
        $this->assertStringContainsString('+2 h 10 min', $text);
        $this->assertStringNotContainsString('RV-OTHER-0001', $text);
    }

    public function test_customer_without_shipments_gets_a_friendly_message(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->assertStringContainsString('no active shipments', $this->texts($user));
    }

    public function test_staff_ticker_reports_network_figures(): void
    {
        $admin = User::factory()->admin()->create();

        Shipment::factory()->count(2)->status(ShipmentStatus::InTransit)->create(['is_delayed' => true, 'delay_minutes' => 300]);
        Shipment::factory()->status(ShipmentStatus::Booked)->create(['is_delayed' => false, 'delay_minutes' => 0]);

        $text = $this->texts($admin);

        $this->assertStringContainsString('3 active', $text);
        $this->assertStringContainsString('2 delayed', $text);
        $this->assertStringContainsString('Most delayed', $text);
        $this->assertStringContainsString('audit event', $text);
        $this->assertStringContainsString('Delay thresholds by scenario', $text);
    }

    public function test_operator_does_not_see_the_audit_item(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->assertStringNotContainsString('audit event', $this->texts($operator));
    }

    public function test_ticker_items_are_cached_per_user(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $first = app(TickerService::class)->for($user);

        Shipment::factory()->status(ShipmentStatus::InTransit)->create(['customer_id' => $user->id]);

        $this->assertSame($first, app(TickerService::class)->for($user));

        app(TickerService::class)->forget($user);

        $this->assertNotSame($first, app(TickerService::class)->for($user));
    }

    public function test_ticker_text_is_escaped(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'name' => '<script>alert(1)</script> Eve']);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
