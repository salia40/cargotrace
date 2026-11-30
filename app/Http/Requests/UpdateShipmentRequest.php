<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Status and shipment_number are intentionally NOT updatable here. */
    public function rules(): array
    {
        return [
            'customer_id' => ['sometimes', Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id' => ['sometimes', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['sometimes', 'string', 'max:255'],
            'weight' => ['sometimes', 'numeric', 'gt:0', 'max:99999999'],
            'volume' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:99999999'],
            'expected_departure' => ['sometimes', 'date'],
            'expected_arrival' => ['sometimes', 'date', 'after:expected_departure'],
        ];
    }
}
