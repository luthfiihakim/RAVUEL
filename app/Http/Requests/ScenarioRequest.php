<?php

namespace App\Http\Requests;

use App\Enums\ExceptionType;
use App\Enums\ScenarioKpi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScenarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('scenario'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'route_label' => ['required', 'string', 'max:255'],
            'delay_threshold_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'primary_exception_type' => ['required', Rule::enum(ExceptionType::class)],
            'kpi' => ['required', Rule::enum(ScenarioKpi::class)],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
