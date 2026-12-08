<?php

namespace App\Http\Resources;

use App\Services\EtaService;
use Illuminate\Http\Request;

class ShipmentDetailResource extends ShipmentResource
{
    public function toArray(Request $request): array
    {
        $eta = app(EtaService::class)->explain($this->resource);
        $currentLocation = $this->resource->currentLocationEvent();

        return array_merge(parent::toArray($request), [
            'eta' => [
                'is_delayed' => $eta['is_delayed'],
                'delay_minutes' => $eta['delay_minutes'],
                'severity' => $eta['severity']?->value,
                'threshold_hours' => $eta['threshold_hours'],
                'compared_value_label' => $eta['effective_label'],
                'compared_value_at' => $eta['effective_at']->toIso8601String(),
                'expected_at' => $eta['expected_at']->toIso8601String(),
                'summary' => $eta['summary'],
            ],
            'current_location' => $currentLocation ? new TrackingEventResource($currentLocation) : null,
        ]);
    }
}
