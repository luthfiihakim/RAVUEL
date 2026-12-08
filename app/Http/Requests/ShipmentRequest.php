<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment
            ? $this->user()->can('update', $shipment)
            : $this->user()->can('create', Shipment::class);
    }

    protected function prepareForValidation(): void
    {
        $shipment = $this->route('shipment');

        if (! $this->isMethod('PATCH') || ! $shipment instanceof Shipment) {
            return;
        }

        $defaults = [
            'expected_departure_at' => $shipment->expected_departure_at->toDateTimeString(),
            'expected_arrival_at' => $shipment->expected_arrival_at->toDateTimeString(),
            'origin_location_id' => $shipment->origin_location_id,
            'destination_location_id' => $shipment->destination_location_id,
        ];

        $this->merge(array_diff_key($defaults, $this->all()));
    }

    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'customer_id' => [...$presence, Rule::exists('users', 'id')->where('role', UserRole::Customer->value)],
            'carrier_id' => [...$presence, Rule::exists('carriers', 'id')->where('is_active', true)],
            'scenario_id' => [...$presence, Rule::exists('scenarios', 'id')->where('is_active', true)],
            'origin_location_id' => [...$presence, 'exists:locations,id'],
            'destination_location_id' => [...$presence, 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => [...$presence, 'string', 'max:100'],
            'weight_kg' => [...$presence, 'numeric', 'gt:0', 'max:9999999999'],
            'volume_cbm' => [...$presence, 'numeric', 'gt:0', 'max:999999999'],
            'expected_departure_at' => [...$presence, 'date'],
            'expected_arrival_at' => [...$presence, 'date', 'after:expected_departure_at'],
            'items' => [...$presence, 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.hs_code' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'destination_location_id.different' => 'Destination must be different from origin.',
            'expected_arrival_at.after' => 'Expected arrival must be after expected departure.',
        ];
    }
}
