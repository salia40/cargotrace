<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageTracking', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'status'      => ['required', Rule::in(Shipment::STATUSES)],
            'event_time'  => ['required', 'date', 'before_or_equal:now'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'latitude'    => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude'   => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['required', 'string', 'max:1000'],
        ];
    }
}
