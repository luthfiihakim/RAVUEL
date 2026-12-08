<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EtaUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateEta', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'estimated_arrival_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
