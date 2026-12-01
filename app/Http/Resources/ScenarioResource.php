<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScenarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'route_label' => $this->route_label,
            'delay_threshold_hours' => $this->delay_threshold_hours,
            'primary_exception_type' => $this->primary_exception_type->value,
            'kpi' => $this->kpi->value,
            'is_active' => $this->is_active,
        ];
    }
}
