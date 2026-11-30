<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'exception_type' => ['required', Rule::in(config('cargotrace.exception_types'))],
            'severity' => ['nullable', Rule::in(['LOW', 'MEDIUM', 'HIGH'])],
            'description' => ['required', 'string', 'max:1000'],
            'new_eta' => ['nullable', 'date'],
        ];
    }
}
