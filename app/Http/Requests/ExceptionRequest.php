<?php

namespace App\Http\Requests;

use App\Enums\ExceptionType;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExceptionRequest extends FormRequest
{
    protected $errorBag = 'exception';

    public function authorize(): bool
    {
        return $this->user()->can('manageExceptions', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::enum(Severity::class)],
            'description' => ['required', 'string', 'max:1000'],
        ];
    }
}
