<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'status' => $this->current_status->value,
            'status_label' => $this->current_status->label(),
            'cargo_type' => $this->cargo_type,
            'weight_kg' => (float) $this->weight_kg,
            'volume_cbm' => (float) $this->volume_cbm,
            'expected_departure_at' => $this->expected_departure_at->toIso8601String(),
            'expected_arrival_at' => $this->expected_arrival_at->toIso8601String(),
            'estimated_arrival_at' => $this->estimated_arrival_at->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'is_delayed' => (bool) $this->is_delayed,
            'delay_minutes' => (int) ($this->delay_minutes ?? 0),
            'delay_severity' => $this->delay_severity?->value,
            'created_at' => $this->created_at->toIso8601String(),
            'customer' => new UserSummaryResource($this->whenLoaded('customer')),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'scenario' => new ScenarioResource($this->whenLoaded('scenario')),
            'origin' => new LocationResource($this->whenLoaded('origin')),
            'destination' => new LocationResource($this->whenLoaded('destination')),
            'items' => ShipmentItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
