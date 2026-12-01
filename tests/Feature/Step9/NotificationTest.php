<?php

namespace Tests\Feature\Step9;

use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ShipmentAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;
    private User $customer;
    private Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->operator = User::factory()->operator()->create();
        $this->customer = User::factory()->create();
        $this->shipment = Shipment::factory()->create(['customer_id' => $this->customer->id]);
    }

    private function kinds(User $user): array
    {
        return $user->notifications()->get()->pluck('data.kind')->all();
    }

    private function setEta(int $hoursLate): void
    {
        $this->patchJson("/api/shipments/{$this->shipment->id}/eta", [
            'estimated_arrival_at' => $this->shipment->expected_arrival_at->copy()->addHours($hoursLate)->toIso8601String(),
            'reason' => 'Test',
        ])->assertOk();
    }

    public function test_new_delay_notifies_staff_and_customer_but_not_the_actor(): void
    {
        Sanctum::actingAs($this->operator);

        $this->setEta(8);

        $this->assertSame(['delayed'], $this->kinds($this->admin));
        $this->assertSame(['delayed'], $this->kinds($this->customer));
        $this->assertSame([], $this->kinds($this->operator));
        $this->assertSame('MEDIUM', $this->customer->notifications()->first()->data['severity']);
    }

    public function test_notification_is_sent_again_only_when_severity_escalates(): void
    {
        Sanctum::actingAs($this->operator);

        $this->setEta(2);
        $this->setEta(8);
        $this->setEta(9);
        $this->setEta(3);

        $this->assertSame(['delayed', 'delayed'], $this->kinds($this->admin));
    }

    public function test_exception_open_and_resolve_notify_stakeholders(): void
    {
        Sanctum::actingAs($this->operator);

        $id = $this->postJson("/api/shipments/{$this->shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Held.',
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED', 'resolution_notes' => 'Cleared.'])->assertOk();

        $this->assertSame(['exception_opened', 'exception_resolved'], collect($this->kinds($this->customer))->sort()->values()->all());
        $this->assertSame(['exception_opened', 'exception_resolved'], collect($this->kinds($this->admin))->sort()->values()->all());
        $this->assertSame([], $this->kinds($this->operator));
    }

    public function test_status_change_notifies_only_the_customer(): void
    {
        Sanctum::actingAs($this->operator);

        $this->postJson("/api/shipments/{$this->shipment->id}/tracking", [
            'event_type' => 'STATUS_CHANGE',
            'status' => 'BOOKED',
            'occurred_at' => now()->subMinute()->toIso8601String(),
        ])->assertCreated();

        $this->assertSame(['status_changed'], $this->kinds($this->customer));
        $this->assertSame([], $this->kinds($this->admin));
    }

    public function test_checkpoint_without_status_change_sends_nothing(): void
    {
        Sanctum::actingAs($this->operator);

        $this->postJson("/api/shipments/{$this->shipment->id}/tracking", [
            'event_type' => 'CHECKPOINT',
            'occurred_at' => now()->subMinute()->toIso8601String(),
            'latitude' => 1.2,
            'longitude' => 103.8,
        ])->assertCreated();

        $this->assertSame([], $this->kinds($this->customer));
    }

    private function alert(User $user, string $title = 'Hello'): string
    {
        $user->notify(new ShipmentAlert([
            'kind' => 'delayed', 'severity' => 'LOW', 'title' => $title, 'message' => 'Body',
            'shipment_id' => $this->shipment->id, 'shipment_number' => $this->shipment->shipment_number,
        ]));

        return $user->notifications()->latest()->first()->id;
    }

    public function test_page_lists_notifications_and_shows_unread_badge(): void
    {
        $this->alert($this->customer, 'Unique alert title');

        $this->actingAs($this->customer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Unique alert title')
            ->assertSee('Mark all as read');

        $this->actingAs($this->customer)->get(route('dashboard'))->assertOk()->assertSee('Notifications');
    }

    public function test_opening_a_notification_marks_it_read_and_goes_to_the_shipment(): void
    {
        $id = $this->alert($this->customer);

        $this->actingAs($this->customer)
            ->post(route('notifications.read', $id))
            ->assertRedirect(route('shipments.show', $this->shipment));

        $this->assertNotNull($this->customer->notifications()->find($id)->read_at);
    }

    public function test_users_cannot_open_other_users_notifications(): void
    {
        $id = $this->alert($this->customer);

        $this->actingAs($this->admin)->post(route('notifications.read', $id))->assertNotFound();

        $this->assertNull($this->customer->notifications()->find($id)->read_at);
    }

    public function test_mark_all_as_read(): void
    {
        $this->alert($this->customer);
        $this->alert($this->customer);

        $this->actingAs($this->customer)->post(route('notifications.readAll'))->assertRedirect(route('notifications.index'));

        $this->assertSame(0, $this->customer->unreadNotifications()->count());
    }

    public function test_api_lists_reads_and_marks_all(): void
    {
        $first = $this->alert($this->customer, 'One');
        $this->alert($this->customer, 'Two');
        $other = $this->alert($this->admin, 'Not yours');
        Sanctum::actingAs($this->customer);

        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta_unread', 2);

        $this->postJson("/api/notifications/{$first}/read")->assertOk()->assertJsonPath('data.title', 'One');
        $this->getJson('/api/notifications?unread=1')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/notifications/{$other}/read")->assertNotFound();

        $this->postJson('/api/notifications/read-all')->assertOk();
        $this->getJson('/api/notifications?unread=1')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_api_notifications_require_a_token(): void
    {
        $this->getJson('/api/notifications')->assertStatus(401);
    }
}
