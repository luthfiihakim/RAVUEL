<?php

namespace Tests\Feature\Security;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class MassAssignmentAndErrorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_registration_cannot_choose_a_role(): void
    {
        $this->post('/register', [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
            'company_name' => 'Evil Inc',
        ]);

        $user = User::where('email', 'intruder@example.com')->firstOrFail();

        $this->assertSame(UserRole::Customer, $user->role);
    }

    public function test_profile_update_cannot_change_the_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Renamed',
            'email' => $user->email,
            'role' => 'admin',
        ]);

        $this->assertSame(UserRole::Customer, $user->refresh()->role);
    }

    public function test_shipment_update_cannot_touch_protected_columns(): void
    {
        $operator = User::factory()->operator()->create();
        $shipment = Shipment::factory()->create();
        $original = $shipment->only(['shipment_number', 'created_by', 'current_status']);
        Sanctum::actingAs($operator);

        $this->patchJson("/api/shipments/{$shipment->id}", [
            'cargo_type' => 'Changed',
            'current_status' => 'DELIVERED',
            'shipment_number' => 'HACKED',
            'created_by' => $operator->id,
            'is_delayed' => true,
            'delay_minutes' => 9999,
            'delivered_at' => now()->toIso8601String(),
        ])->assertOk();

        $shipment->refresh();

        $this->assertSame('Changed', $shipment->cargo_type);
        $this->assertSame($original['shipment_number'], $shipment->shipment_number);
        $this->assertSame($original['created_by'], $shipment->created_by);
        $this->assertSame(ShipmentStatus::Created, $shipment->current_status);
        $this->assertFalse($shipment->is_delayed);
        $this->assertNull($shipment->delivered_at);
    }

    public function test_unexpected_errors_do_not_leak_details_through_the_api(): void
    {
        config(['app.debug' => true]);
        Route::get('api/_boom', fn () => throw new RuntimeException('secret-detail-do-not-leak'));

        $response = $this->getJson('/api/_boom');

        $response->assertStatus(500)->assertExactJson(['message' => 'Server error.']);
        $this->assertStringNotContainsString('secret-detail', $response->getContent());
        $this->assertStringNotContainsString('RuntimeException', $response->getContent());
    }

    public function test_api_errors_use_a_single_json_shape(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/does-not-exist')->assertStatus(404)->assertJsonStructure(['message']);
        $this->deleteJson('/api/user')->assertStatus(405)->assertJsonStructure(['message']);
        $this->getJson('/api/shipments/abc')->assertStatus(404)->assertJsonPath('message', 'Resource not found.');
    }

    public function test_web_404_does_not_expose_framework_details(): void
    {
        $response = $this->get('/no-such-page');

        $response->assertNotFound();
        $this->assertStringNotContainsString('vendor/laravel', $response->getContent());
    }
}
