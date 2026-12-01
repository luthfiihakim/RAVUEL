<?php

namespace Tests\Feature\Step9;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\Support\CreatesPayloads;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayloads;

    public function test_shipment_creation_is_logged_with_the_acting_user(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)
            ->post(route('shipments.store'), $this->shipmentPayload())
            ->assertRedirect();

        $log = AuditLog::where('action', 'created')->where('auditable_type', Shipment::class)->sole();

        $this->assertSame($operator->id, $log->user_id);
        $this->assertSame('Electronics', $log->new_values['cargo_type']);
        $this->assertNotNull($log->ip_address);
    }

    public function test_update_logs_old_and_new_values(): void
    {
        $shipment = Shipment::factory()->create(['cargo_type' => 'Old']);
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->patchJson("/api/shipments/{$shipment->id}", ['cargo_type' => 'New'])->assertOk();

        $log = AuditLog::where('action', 'updated')->where('auditable_id', $shipment->id)->where('auditable_type', Shipment::class)->firstOrFail();

        $this->assertSame('Old', $log->old_values['cargo_type']);
        $this->assertSame('New', $log->new_values['cargo_type']);
        $this->assertArrayNotHasKey('updated_at', $log->new_values);
    }

    public function test_delete_is_logged(): void
    {
        $shipment = Shipment::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('shipments.destroy', $shipment))->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'deleted',
            'auditable_type' => Shipment::class,
            'auditable_id' => $shipment->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_master_data_and_scenario_changes_are_logged(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $scenario = Scenario::factory()->create(['delay_threshold_hours' => 12]);

        $this->postJson('/api/carriers', ['name' => 'Audit Line', 'code' => 'adl', 'mode' => 'sea', 'is_active' => true])->assertCreated();
        $this->putJson("/api/scenarios/{$scenario->id}", [
            'name' => $scenario->name,
            'route_label' => $scenario->route_label,
            'delay_threshold_hours' => 30,
            'primary_exception_type' => 'CUSTOMS_HOLD',
            'kpi' => 'on_time_rate',
            'is_active' => true,
        ])->assertOk();

        $this->assertTrue(AuditLog::where('auditable_type', Carrier::class)->where('action', 'created')->exists());

        $log = AuditLog::where('auditable_type', Scenario::class)->where('action', 'updated')->firstOrFail();
        $this->assertEquals(12, $log->old_values['delay_threshold_hours']);
        $this->assertEquals(30, $log->new_values['delay_threshold_hours']);
    }

    public function test_sign_in_events_are_logged_without_passwords(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertTrue(AuditLog::where('action', 'auth.failed')->exists());
        $this->assertTrue(AuditLog::where('action', 'auth.login')->where('user_id', $user->id)->exists());
        $this->assertStringNotContainsString('wrong-password', AuditLog::all()->toJson());
        $this->assertStringNotContainsString('"password"', AuditLog::all()->toJson());
    }

    public function test_api_login_attempts_are_logged(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'nope-nope'])->assertStatus(401);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])->assertOk();

        $this->assertTrue(AuditLog::where('action', 'auth.failed')->exists());
        $this->assertTrue(AuditLog::where('action', 'auth.login')->where('user_id', $user->id)->exists());
    }

    public function test_only_admin_can_open_the_audit_log(): void
    {
        $this->get(route('audit.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->operator()->create())->get(route('audit.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('audit.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('audit.index'))->assertOk();
    }

    public function test_filters_narrow_the_list(): void
    {
        $admin = User::factory()->admin()->create();
        Carrier::factory()->create();
        Shipment::factory()->create();

        $this->actingAs($admin)
            ->get(route('audit.index', ['entity' => 'carrier', 'action' => 'created']))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->count() > 0
                && $logs->every(fn ($log) => $log->auditable_type === Carrier::class && $log->action === 'created'));

        $this->actingAs($admin)->get(route('audit.index', ['entity' => 'bogus']))->assertSessionHasErrors('entity');
    }

    public function test_audit_logs_are_immutable(): void
    {
        $log = AuditLog::create(['action' => 'test']);

        $this->expectException(LogicException::class);

        $log->update(['action' => 'changed']);
    }

    public function test_audit_logs_cannot_be_deleted(): void
    {
        $log = AuditLog::create(['action' => 'test']);

        $this->expectException(LogicException::class);

        $log->delete();
    }
}
