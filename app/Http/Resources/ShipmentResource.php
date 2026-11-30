<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ]),
            'carrier' => $this->whenLoaded('carrier', fn () => [
                'id' => $this->carrier->id,
                'name' => $this->carrier->name,
                'code' => $this->carrier->code,
            ]),
            'origin' => $this->whenLoaded('origin'),
            'destination' => $this->whenLoaded('destination'),
            'cargo_type' => $this->cargo_type,
            'weight' => (float) $this->weight,
            'volume' => $this->volume !== null ? (float) $this->volume : null,
            'expected_departure' => $this->expected_departure?->toIso8601String(),
            'expected_arrival' => $this->expected_arrival?->toIso8601String(),
            'current_eta' => $this->current_eta?->toIso8601String(),
            'current_status' => $this->current_status,
            'is_delayed' => (bool) $this->is_delayed,
            'delay_severity' => $this->delay_severity,
            'items' => $this->whenLoaded('items'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
