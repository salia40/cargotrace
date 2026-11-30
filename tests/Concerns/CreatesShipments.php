<?php

namespace Tests\Concerns;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;

trait CreatesShipments
{
    protected function makeUser(string $role = 'customer'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function refs(): array
    {
        return [
            Carrier::firstOrCreate(['code' => 'MAEU'], ['name' => 'Maersk Line']),
            Location::firstOrCreate(['name' => 'Tanjung Priok'], ['type' => 'PORT', 'latitude' => -6.1045, 'longitude' => 106.8805]),
            Location::firstOrCreate(['name' => 'Singapore Port'], ['type' => 'PORT', 'latitude' => 1.2644, 'longitude' => 103.8223]),
        ];
    }

    protected function makeShipment(User $customer, array $overrides = []): Shipment
    {
        [$carrier, $origin, $dest] = $this->refs();

        return Shipment::create(array_merge([
            'shipment_number'         => 'CT-TEST-' . fake()->unique()->numberBetween(1000, 99999),
            'customer_id'             => $customer->id,
            'carrier_id'              => $carrier->id,
            'origin_location_id'      => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type'              => 'FCL 40ft',
            'weight'                  => 1000,
            'volume'                  => 10,
            'expected_departure'      => now()->addDay(),
            'expected_arrival'        => now()->addDays(5),
            'current_eta'             => now()->addDays(5),
            'current_status'          => 'CREATED',
        ], $overrides));
    }

    protected function shipmentPayload(User $customer): array
    {
        [$carrier, $origin, $dest] = $this->refs();

        return [
            'customer_id'             => $customer->id,
            'carrier_id'              => $carrier->id,
            'origin_location_id'      => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type'              => 'LCL Coffee',
            'weight'                  => 4200,
            'volume'                  => 12,
            'expected_departure'      => now()->addDay()->toDateTimeString(),
            'expected_arrival'        => now()->addDays(4)->toDateTimeString(),
        ];
    }
}
