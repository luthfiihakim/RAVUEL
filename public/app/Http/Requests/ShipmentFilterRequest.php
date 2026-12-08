<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShipmentFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sorts = [];

        foreach (Shipment::SORTABLE as $column) {
            $sorts[] = $column;
            $sorts[] = '-'.$column;
        }

        return [
            'status' => ['nullable', Rule::enum(ShipmentStatus::class)],
            'carrier_id' => ['nullable', 'integer'],
            'scenario_id' => ['nullable', 'integer'],
            'origin_location_id' => ['nullable', 'integer'],
            'destination_location_id' => ['nullable', 'integer'],
            'is_delayed' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', Rule::in($sorts)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
