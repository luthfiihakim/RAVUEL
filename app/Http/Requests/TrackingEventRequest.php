<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('addTracking', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', Rule::in([
                TrackingEventType::StatusChange->value,
                TrackingEventType::Checkpoint->value,
            ])],
            'status' => ['nullable', Rule::enum(ShipmentStatus::class), 'required_if:event_type,'.TrackingEventType::StatusChange->value],
            'occurred_at' => ['required', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $isCheckpoint = $this->input('event_type') === TrackingEventType::Checkpoint->value;

                if ($isCheckpoint && ! $this->filled('location_id') && ! $this->filled('latitude')) {
                    $validator->errors()->add('location_id', 'A checkpoint needs a location or coordinates.');
                }
            },
        ];
    }
}
