<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shipment> */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        $departure = now()->subDays(2);
        $arrival = now()->addDays(8);

        return [
            'shipment_number' => 'CT-'.date('Y').'-'.fake()->unique()->numberBetween(10000, 99999),
            'customer_id' => User::factory(),
            'carrier_id' => Carrier::factory(),
            'origin_location_id' => Location::factory(),
            'destination_location_id' => Location::factory(),
            'cargo_type' => 'FCL 20ft - Test cargo',
            'weight' => 1000,
            'volume' => 20,
            'expected_departure' => $departure,
            'expected_arrival' => $arrival,
            'current_eta' => $arrival,
            'current_status' => 'CREATED',
            'is_delayed' => false,
            'delay_severity' => 'NONE',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['current_status' => $status]);
    }
}
