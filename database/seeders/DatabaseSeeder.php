<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /** Pelabuhan nyata (koordinat sebenarnya). */
    private array $ports = [
        'jakarta' => ['Port of Tanjung Priok, Jakarta', -6.1045, 106.8805, 'Jakarta Utara, Indonesia'],
        'singapore' => ['Port of Singapore', 1.2644, 103.8223, 'Tanjong Pagar, Singapore'],
        'rotterdam' => ['Port of Rotterdam', 51.9490, 4.1453, 'Rotterdam, Netherlands'],
        'hamburg' => ['Port of Hamburg', 53.5396, 9.9689, 'Hamburg, Germany'],
        'colombo' => ['Port of Colombo', 6.9497, 79.8428, 'Colombo, Sri Lanka'],
        'portsaid' => ['Port Said East Port', 31.2653, 32.3019, 'Port Said, Egypt'],
        'shanghai' => ['Port of Shanghai', 31.2304, 121.4737, 'Shanghai, China'],
        'busan' => ['Port of Busan', 35.1028, 129.0403, 'Busan, South Korea'],
        'jebelali' => ['Jebel Ali Port, Dubai', 25.0118, 55.0610, 'Dubai, UAE'],
        'nhavasheva' => ['Nhava Sheva (JNPT), Mumbai', 18.9500, 72.9500, 'Navi Mumbai, India'],
        'newyork' => ['Port of New York & New Jersey', 40.6684, -74.0445, 'New York, USA'],
        'santos' => ['Port of Santos', -23.9608, -46.3336, 'Santos, Brazil'],
    ];

    /**
     * Jalur laut perkiraan (via = titik antara). Garis lurus antar titik adalah
     * pendekatan, bukan rute navigasi resmi kapal.
     */
    private function routes(): array
    {
        $sea = fn ($lat, $lng, $name) => ['lat' => $lat, 'lng' => $lng, 'name' => $name];
        $port = fn ($key) => ['port' => $key];

        $asiaEuropeWest = [
            $port('singapore'),
            $sea(6.2, 96.0, 'Andaman Sea'),
            $port('colombo'),
            $sea(12.6, 47.5, 'Gulf of Aden'),
            $port('portsaid'),
            $sea(36.0, -5.4, 'Strait of Gibraltar'),
            $sea(49.9, -3.0, 'English Channel'),
        ];

        return [
            'JKT-RTM' => ['jakarta', 'rotterdam', $asiaEuropeWest],
            'SHA-HAM' => ['shanghai', 'hamburg', array_merge([
                $sea(22.0, 118.0, 'South China Sea'),
            ], $asiaEuropeWest, [$sea(51.0, 1.8, 'Strait of Dover'), $sea(53.9, 7.0, 'North Sea')])],
            'JKT-SIN' => ['jakarta', 'singapore', [$sea(-1.5, 104.8, 'Bangka Strait')]],
            'SIN-DXB' => ['singapore', 'jebelali', [
                $sea(6.2, 96.0, 'Andaman Sea'), $port('colombo'),
                $sea(22.0, 62.0, 'Arabian Sea'), $sea(25.6, 56.5, 'Strait of Hormuz'),
            ]],
            'JKT-PUS' => ['jakarta', 'busan', [
                $port('singapore'), $sea(10.0, 109.5, 'South China Sea'),
                $sea(22.0, 118.0, 'Taiwan Strait'), $sea(33.0, 127.5, 'East China Sea'),
            ]],
            'DXB-BOM' => ['jebelali', 'nhavasheva', [$sea(25.6, 56.5, 'Strait of Hormuz'), $sea(22.0, 62.5, 'Arabian Sea')]],
            'RTM-SSZ' => ['rotterdam', 'santos', [
                $sea(51.2, 2.0, 'North Sea'), $sea(49.5, -5.0, 'Bay of Biscay'), $sea(40.0, -12.0, 'Atlantic Ocean'),
                $sea(20.0, -25.0, 'Atlantic Ocean'), $sea(0.0, -30.0, 'Equatorial Atlantic'),
                $sea(-15.0, -35.0, 'South Atlantic'), $sea(-22.5, -38.5, 'Off Brazilian Coast'), $sea(-26.0, -44.0, 'Santos Approach'),
            ]],
            'HAM-NYC' => ['hamburg', 'newyork', [
                $sea(53.9, 7.0, 'North Sea'), $sea(51.0, 1.8, 'Strait of Dover'), $sea(49.5, -5.5, 'Western Approaches'),
                $sea(48.0, -20.0, 'North Atlantic'), $sea(44.0, -45.0, 'North Atlantic'), $sea(40.0, -69.0, 'Off Nantucket'),
            ]],
        ];
    }

    public function run(): void
    {
        $eta = new EtaService();
        $notifier = app(NotificationService::class);

        // ---- Akun ----
        $admin = User::create(['name' => 'Admin CargoTrace', 'email' => 'admin@cargotrace.test', 'role' => 'admin', 'password' => Hash::make('password')]);
        $operator = User::create(['name' => 'Operator Logistik', 'email' => 'operator@cargotrace.test', 'role' => 'operator', 'password' => Hash::make('password')]);
        $customers = [
            User::create(['name' => 'PT Nusantara Ekspor', 'email' => 'customer@cargotrace.test', 'role' => 'customer', 'password' => Hash::make('password')]),
            User::create(['name' => 'PT Samudra Logistik', 'email' => 'samudra@cargotrace.test', 'role' => 'customer', 'password' => Hash::make('password')]),
            User::create(['name' => 'CV Arunika Trading', 'email' => 'arunika@cargotrace.test', 'role' => 'customer', 'password' => Hash::make('password')]),
        ];

        // ---- Carrier ----
        $carriers = [];
        foreach ([
            'maersk' => ['Maersk Line', 'MAEU', 'support@maersk.com'],
            'cma' => ['CMA CGM', 'CMDU', 'ops@cma-cgm.com'],
            'msc' => ['MSC Mediterranean Shipping', 'MSCU', 'help@msc.com'],
            'evergreen' => ['Evergreen Line', 'EGLV', 'cs@evergreen-line.com'],
            'cosco' => ['COSCO Shipping', 'COSU', 'service@coscon.com'],
            'hapag' => ['Hapag-Lloyd', 'HLCU', 'info@hlag.com'],
        ] as $k => $c) {
            $carriers[$k] = Carrier::create(['name' => $c[0], 'code' => $c[1], 'contact_info' => $c[2]]);
        }

        // ---- Lokasi ----
        $loc = [];
        foreach ($this->ports as $k => $p) {
            $loc[$k] = Location::create(['name' => $p[0], 'type' => 'PORT', 'address' => $p[3], 'latitude' => $p[1], 'longitude' => $p[2]]);
        }

        $routes = $this->routes();

        /*
         * Spesifikasi pengiriman:
         * [nomor, customer, carrier, route, reverse?, status, berangkat (hari dari sekarang, negatif=lalu),
         *  lama pelayaran (hari), keterlambatan (jam), titik via yang sudah dilewati, kargo, berat, volume, exceptions]
         */
        $specs = [
            ['CT-2026-8841', 0, 'maersk', 'JKT-RTM', false, 'IN_TRANSIT', -12, 28, 30, 4, 'FCL 40ft - Electronics', 18500, 67.5,
                [['CUSTOMS_HOLD', 'HIGH', 'INVESTIGATING', 'Inspeksi bea cukai untuk verifikasi HS code di hub transit.', -1]]],
            ['CT-2026-8842', 1, 'cma', 'JKT-RTM', false, 'IN_TRANSIT', -20, 28, 0, 6, 'FCL 20ft - Palm Oil Derivatives', 21000, 28.0, []],
            ['CT-2026-8843', 2, 'msc', 'SHA-HAM', false, 'IN_TRANSIT', -15, 30, 14, 5, 'FCL 40ft - Machinery Parts', 24000, 66.0,
                [['PORT_CONGESTION', 'MEDIUM', 'OPEN', 'Antrean kapal di Terusan Suez menambah waktu tunggu.', -2]]],
            ['CT-2026-8844', 0, 'evergreen', 'SHA-HAM', true, 'IN_TRANSIT', -9, 30, 0, 4, 'FCL 40ft - Furniture', 17000, 62.0, []],
            ['CT-2026-8845', 1, 'cosco', 'SIN-DXB', false, 'IN_TRANSIT', -6, 11, 5, 2, 'FCL 20ft - Electronics Components', 12500, 25.0,
                [['WEATHER_DELAY', 'LOW', 'INVESTIGATING', 'Gelombang tinggi di Laut Arab memperlambat kapal.', -1]]],
            ['CT-2026-8846', 2, 'hapag', 'RTM-SSZ', false, 'IN_TRANSIT', -10, 16, 0, 5, 'FCL 40ft - Auto Parts', 19500, 60.0, []],
            ['CT-2026-8847', 0, 'maersk', 'HAM-NYC', false, 'IN_TRANSIT', -5, 11, 26, 4, 'FCL 40ft - Pharmaceuticals (Reefer)', 14000, 55.0,
                [['DOCUMENTATION_ISSUE', 'HIGH', 'OPEN', 'Dokumen sertifikat suhu belum lengkap.', -1], ['DAMAGED', 'MEDIUM', 'OPEN', 'Kerusakan ringan pada segel kontainer.', 0]]],
            ['CT-2026-8848', 1, 'cma', 'JKT-PUS', false, 'IN_TRANSIT', -8, 14, 0, 3, 'FCL 20ft - Rubber', 20000, 26.0, []],
            ['CT-2026-8849', 2, 'msc', 'DXB-BOM', false, 'IN_TRANSIT', -3, 6, 2, 1, 'LCL - Textiles', 5200, 14.0, []],
            ['CT-2026-9001', 0, 'cma', 'JKT-SIN', false, 'DELIVERED', -9, 3, 0, 1, 'LCL - Processed Coffee Beans', 4200, 12.0, []],
            ['CT-2026-9002', 1, 'evergreen', 'JKT-PUS', false, 'DELIVERED', -30, 14, 36, 3, 'FCL 40ft - Chemicals', 22000, 60.0,
                [['MISROUTED', 'MEDIUM', 'RESOLVED', 'Kontainer sempat salah muat dan dialihkan.', -20]]],
            ['CT-2026-9003', 2, 'cosco', 'SIN-DXB', true, 'DELIVERED', -25, 11, 0, 3, 'FCL 20ft - Spare Parts', 9800, 24.0, []],
            ['CT-2026-9004', 0, 'hapag', 'RTM-SSZ', true, 'DELIVERED', -40, 16, 4, 6, 'FCL 40ft - Machinery', 23000, 64.0, []],
            ['CT-2026-9015', 0, 'cma', 'JKT-SIN', false, 'PICKED_UP', 0, 3, 0, 0, 'LCL - Sumatra Arabica Green Beans', 4200, 12.0, []],
            ['CT-2026-9016', 1, 'msc', 'JKT-RTM', false, 'PICKED_UP', 1, 28, 0, 0, 'FCL 40ft - Rattan Furniture', 11000, 60.0, []],
            ['CT-2026-9017', 2, 'maersk', 'SHA-HAM', true, 'BOOKED', 3, 30, 0, 0, 'FCL 20ft - Wood Panels', 15500, 27.0, []],
            ['CT-2026-9018', 0, 'evergreen', 'HAM-NYC', true, 'BOOKED', 4, 11, 0, 0, 'LCL - Spices', 3100, 9.0, []],
            ['CT-2026-9019', 1, 'cosco', 'RTM-SSZ', false, 'CREATED', 6, 16, 0, 0, 'FCL 20ft - Cocoa', 18000, 28.0, []],
        ];

        foreach ($specs as $sp) {
            [$number, $ci, $carrier, $routeKey, $reverse, $status, $depDays, $transitDays, $delayHours, $passed, $cargo, $weight, $volume, $exceptions] = $sp;

            [$fromKey, $toKey, $via] = $routes[$routeKey];
            if ($reverse) {
                [$fromKey, $toKey] = [$toKey, $fromKey];
                $via = array_reverse($via);
            }

            $departure = now()->addDays($depDays);
            $expectedArrival = $departure->copy()->addDays($transitDays);
            $actualArrival = $expectedArrival->copy()->addHours($delayHours);

            $shipment = Shipment::create([
                'shipment_number' => $number,
                'customer_id' => $customers[$ci]->id,
                'carrier_id' => $carriers[$carrier]->id,
                'origin_location_id' => $loc[$fromKey]->id,
                'destination_location_id' => $loc[$toKey]->id,
                'cargo_type' => $cargo,
                'weight' => $weight,
                'volume' => $volume,
                'expected_departure' => $departure,
                'expected_arrival' => $expectedArrival,
                'current_eta' => $status === 'DELIVERED' ? $actualArrival : $expectedArrival->copy()->addHours($delayHours),
                'current_status' => $status,
                'is_delayed' => false,
                'delay_severity' => 'NONE',
            ]);

            ShipmentItem::create([
                'shipment_id' => $shipment->id,
                'item_name' => $cargo,
                'quantity' => random_int(10, 500),
                'description' => 'Standard export packaging',
            ]);

            // --- Tracking events ---
            $origin = $loc[$fromKey];
            $dest = $loc[$toKey];
            $event = function (string $st, $time, $place, string $desc) use ($shipment, $operator) {
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => $st,
                    'event_time' => $time,
                    'location_id' => $place instanceof Location ? $place->id : null,
                    'latitude' => $place instanceof Location ? $place->latitude : $place['lat'],
                    'longitude' => $place instanceof Location ? $place->longitude : $place['lng'],
                    'description' => $desc,
                    'created_by' => $operator->id,
                ]);
            };
            $resolve = fn (array $pt) => isset($pt['port']) ? $loc[$pt['port']] : $pt;
            $nameOf = fn ($pt) => $pt instanceof Location ? $pt->name : $pt['name'];

            if ($status === 'CREATED') {
                $event('CREATED', now()->subDay(), $origin, 'Shipment order registered in system.');
            } elseif ($status === 'BOOKED') {
                $event('CREATED', now()->subDays(2), $origin, 'Shipment order registered in system.');
                $event('BOOKED', now()->subDay(), $origin, 'Booking confirmed with carrier.');
            } elseif ($status === 'PICKED_UP') {
                $event('CREATED', now()->subDays(3), $origin, 'Shipment order registered in system.');
                $event('BOOKED', now()->subDays(2), $origin, 'Booking confirmed with carrier.');
                $event('PICKED_UP', now()->subHours(2), $origin, 'Cargo picked up from shipper.');
            } else {
                $event('CREATED', $departure->copy()->subDays(3), $origin, 'Shipment order registered in system.');
                $event('BOOKED', $departure->copy()->subDays(2), $origin, 'Booking confirmed with carrier.');
                $event('PICKED_UP', $departure->copy()->subDay(), $origin, 'Cargo picked up from shipper.');
                $event('IN_TRANSIT', $departure, $origin, 'Vessel departed origin port.');

                $totalPts = $status === 'DELIVERED' ? count($via) : min($passed, count($via));
                $endTime = $status === 'DELIVERED' ? $actualArrival : now();
                $span = $endTime->getTimestamp() - $departure->getTimestamp();

                for ($i = 1; $i <= $totalPts; $i++) {
                    $pt = $resolve($via[$i - 1]);
                    $time = $departure->copy()->addSeconds((int) ($span * $i / ($totalPts + 1)));
                    $event('IN_TRANSIT', $time, $pt, 'Vessel position: '.$nameOf($pt));
                }

                if ($status === 'DELIVERED') {
                    $event('DELIVERED', $actualArrival, $dest, 'Cargo delivered to consignee.');
                }
            }

            // --- Hitung delay dengan aturan yang sama seperti aplikasi ---
            $evaluation = $eta->evaluateDelay($shipment->fresh());
            $shipment->update([
                'is_delayed' => $evaluation['is_delayed'],
                'delay_severity' => $evaluation['severity'],
            ]);

            if ($evaluation['is_delayed']) {
                $notifier->notifyShipment(
                    $shipment->fresh(), 'DELAY_DETECTED', 'Keterlambatan terdeteksi',
                    "Pengiriman {$number} diperkirakan terlambat {$evaluation['delay_hours']} jam (tingkat {$evaluation['severity']}).",
                    $evaluation['severity'], true, null
                );
            }
            if ($status === 'DELIVERED') {
                $notifier->notifyShipment(
                    $shipment->fresh(), 'STATUS_CHANGED', 'Status pengiriman diperbarui',
                    "Pengiriman {$number} telah diterima di tujuan.", 'INFO', false, null
                );
            }

            foreach ($exceptions as $ex) {
                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'exception_type' => $ex[0],
                    'severity' => $ex[1],
                    'status' => $ex[2],
                    'description' => $ex[3],
                    'detected_at' => now()->addDays($ex[4]),
                    'resolved_at' => $ex[2] === 'RESOLVED' ? now()->addDays($ex[4] + 1) : null,
                ]);

                if ($ex[2] !== 'RESOLVED') {
                    $notifier->notifyShipment(
                        $shipment->fresh(), 'EXCEPTION_REPORTED', 'Exception baru: '.str_replace('_', ' ', $ex[0]),
                        $ex[3], $ex[1], true, null
                    );
                }
            }
        }
    }
}
