<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST')
            ? $this->user()->can('create', Shipment::class)
            : $this->user()->can('update', $this->route('shipment'));
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';

        $arrival = [$req, 'date'];
        if ($this->filled('expected_departure')) {
            $arrival[] = 'after:expected_departure';
        }

        return [
            'customer_id'             => [$req, Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id'              => [$req, 'exists:carriers,id'],
            'origin_location_id'      => [$req, 'exists:locations,id'],
            'destination_location_id' => [$req, 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type'              => [$req, 'string', 'max:255'],
            'weight'                  => [$req, 'numeric', 'gt:0', 'max:99999999.99'],
            'volume'                  => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'expected_departure'      => [$req, 'date'],
            'expected_arrival'        => $arrival,

            'items'                   => ['sometimes', 'array', 'max:50'],
            'items.*.item_name'       => ['required', 'string', 'max:255'],
            'items.*.quantity'        => ['required', 'integer', 'min:1'],
            'items.*.description'     => ['nullable', 'string', 'max:1000'],
        ];
    }
}
