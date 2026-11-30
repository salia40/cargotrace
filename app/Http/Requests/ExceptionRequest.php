<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageExceptions', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'exception_type' => ['required', Rule::in([
                'CUSTOMS_HOLD', 'WEATHER_DELAY', 'PORT_CONGESTION',
                'DAMAGED', 'MISROUTED', 'DOCUMENTATION_ISSUE',
            ])],
            'severity'       => ['nullable', Rule::in(['LOW', 'MEDIUM', 'HIGH'])],
            'description'    => ['required', 'string', 'max:1000'],
            'new_eta'        => ['nullable', 'date'],
        ];
    }
}
