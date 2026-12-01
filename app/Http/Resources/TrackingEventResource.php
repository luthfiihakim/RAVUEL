<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackingEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'event_type' => $this->event_type->value,
            'status_after' => $this->status_after?->value,
            'location_id' => $this->location_id,
            'location_name' => $this->location_name,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'occurred_at' => $this->occurred_at->toIso8601String(),
            'description' => $this->description,
            'is_exception' => $this->is_exception,
            'created_by' => new UserSummaryResource($this->whenLoaded('creator')),
        ];
    }
}
