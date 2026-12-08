<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;

class MapService
{
    private const FLEET_LIMIT = 500;

    public function shipment(Shipment $shipment): array
    {
        $shipment->loadMissing(['origin', 'destination']);

        $path = $shipment->trackingEvents()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(fn (TrackingEvent $event) => [
                'latitude' => (float) $event->latitude,
                'longitude' => (float) $event->longitude,
                'label' => $event->location_name ?: $event->event_type->label(),
                'description' => $event->description,
                'occurred_at' => $event->occurred_at->toIso8601String(),
            ])
            ->values();

        return [
            'shipment_number' => $shipment->shipment_number,
            'status' => $shipment->current_status->value,
            'origin' => $this->point($shipment->origin),
            'destination' => $this->point($shipment->destination),
            'path' => $path->all(),
            'current' => $path->last(),
        ];
    }

    public function fleet(User $user): array
    {
        $shipments = Shipment::query()
            ->visibleTo($user)
            ->whereNotIn('current_status', [ShipmentStatus::Delivered->value, ShipmentStatus::Cancelled->value])
            ->with(['origin', 'destination', 'carrier'])
            ->orderBy('id')
            ->limit(self::FLEET_LIMIT)
            ->get();

        $latest = TrackingEvent::query()
            ->whereIn('shipment_id', $shipments->pluck('id'))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->groupBy('shipment_id')
            ->map(fn ($events) => $events->last());

        return $shipments->map(function (Shipment $shipment) use ($latest) {
            $event = $latest->get($shipment->id);

            return [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'url' => route('shipments.show', $shipment),
                'status' => $shipment->current_status->label(),
                'carrier' => $shipment->carrier->name,
                'route' => $shipment->origin->city.' → '.$shipment->destination->city,
                'is_delayed' => (bool) $shipment->is_delayed,
                'delay_severity' => $shipment->delay_severity?->value,
                'tracked' => $event !== null,
                'latitude' => (float) ($event?->latitude ?? $shipment->origin->latitude),
                'longitude' => (float) ($event?->longitude ?? $shipment->origin->longitude),
            ];
        })->values()->all();
    }

    private function point(Location $location): array
    {
        return [
            'name' => $location->name,
            'city' => $location->city,
            'country' => $location->country,
            'latitude' => (float) $location->latitude,
            'longitude' => (float) $location->longitude,
        ];
    }
}
