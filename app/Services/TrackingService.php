<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(private EtaService $eta)
    {
    }

    public function recordCreated(Shipment $shipment, User $actor): TrackingEvent
    {
        $origin = Location::findOrFail($shipment->origin_location_id);

        return $this->persist($shipment, [
            'event_type' => TrackingEventType::StatusChange,
            'status_after' => ShipmentStatus::Created,
            'location_id' => $origin->id,
            'location_name' => $origin->name,
            'latitude' => $origin->latitude,
            'longitude' => $origin->longitude,
            'occurred_at' => now(),
            'description' => 'Shipment created.',
        ], $actor);
    }

    public function recordSystemEvent(Shipment $shipment, TrackingEventType $type, string $description, User $actor, bool $isException = false): TrackingEvent
    {
        $at = now();
        $latest = TrackingEvent::query()->where('shipment_id', $shipment->id)->max('occurred_at');

        if ($latest !== null && $at->lt(Carbon::parse($latest))) {
            $at = Carbon::parse($latest);
        }

        return $this->persist($shipment, [
            'event_type' => $type,
            'status_after' => $shipment->current_status,
            'occurred_at' => $at,
            'description' => $description,
        ], $actor, $isException);
    }

    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $shipment = Shipment::query()->whereKey($shipment->getKey())->lockForUpdate()->firstOrFail();

            $type = TrackingEventType::tryFrom((string) ($data['event_type'] ?? ''));

            if (! in_array($type, [TrackingEventType::StatusChange, TrackingEventType::Checkpoint], true)) {
                throw ValidationException::withMessages(['event_type' => 'Unsupported event type.']);
            }

            $occurredAt = Carbon::parse($data['occurred_at'])->setTimezone(config('app.timezone'))->startOfSecond();

            $this->assertOpen($shipment);
            $this->assertChronology($shipment, $occurredAt);

            $statusAfter = $shipment->current_status;

            if ($type === TrackingEventType::StatusChange) {
                $statusAfter = $this->resolveNextStatus($shipment, $data['status'] ?? null);
            }

            return $this->persist($shipment, array_merge($this->resolveLocation($data), [
                'event_type' => $type,
                'status_after' => $statusAfter,
                'occurred_at' => $occurredAt,
                'description' => $data['description'] ?? null,
            ]), $actor);
        });
    }

    private function persist(Shipment $shipment, array $attributes, User $actor, bool $isException = false): TrackingEvent
    {
        $event = new TrackingEvent($attributes);
        $event->shipment_id = $shipment->id;
        $event->created_by = $actor->id;
        $event->is_exception = $isException;
        $event->save();

        if ($shipment->current_status !== $attributes['status_after']) {
            $shipment->current_status = $attributes['status_after'];

            if ($attributes['status_after'] === ShipmentStatus::Delivered) {
                $shipment->delivered_at = $attributes['occurred_at'];
            }

            $shipment->save();

            if ($attributes['status_after']->isTerminal()) {
                $this->eta->refresh($shipment);
            }

            app(AlertService::class)->statusChanged($shipment, $attributes['status_after']);
        }

        return $event;
    }

    private function assertOpen(Shipment $shipment): void
    {
        if ($shipment->current_status->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => "This shipment is {$shipment->current_status->label()} and cannot receive new tracking events.",
            ]);
        }
    }

    private function assertChronology(Shipment $shipment, Carbon $occurredAt): void
    {
        if ($occurredAt->gt(now()->addMinutes(5))) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Event time cannot be in the future.',
            ]);
        }

        $latest = TrackingEvent::query()->where('shipment_id', $shipment->id)->max('occurred_at');

        if ($latest !== null && $occurredAt->lt(Carbon::parse($latest))) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Event time cannot be earlier than the latest event ('.Carbon::parse($latest)->format('d M Y H:i').').',
            ]);
        }
    }

    private function resolveNextStatus(Shipment $shipment, ?string $requested): ShipmentStatus
    {
        $next = ShipmentStatus::tryFrom((string) $requested);

        if ($next === null) {
            throw ValidationException::withMessages(['status' => 'Select the new shipment status.']);
        }

        if (! $shipment->current_status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => "Invalid status transition: {$shipment->current_status->label()} → {$next->label()}.",
            ]);
        }

        return $next;
    }

    private function resolveLocation(array $data): array
    {
        $location = ! empty($data['location_id']) ? Location::find($data['location_id']) : null;

        return [
            'location_id' => $location?->id,
            'location_name' => $data['location_name'] ?? $location?->name,
            'latitude' => $data['latitude'] ?? $location?->latitude,
            'longitude' => $data['longitude'] ?? $location?->longitude,
        ];
    }
}
