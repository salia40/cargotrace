<?php

/*
|--------------------------------------------------------------------------
| CargoTrace business-rule parameters
|--------------------------------------------------------------------------
| Every group gets different parameters (see "Unique group scenario" in the
| project brief). Change them in .env - no code change required.
|
|   Group A: CARGOTRACE_DELAY_LOW_MAX_HOURS=12 ...
*/

return [

    'delay' => [
        // A shipment is flagged "delayed" when current ETA exceeds the expected
        // arrival by MORE than this many hours (0 = any delay counts).
        'min_hours' => (float) env('CARGOTRACE_DELAY_MIN_HOURS', 0),

        // 0 .. low_max hours            => LOW
        // > low_max .. medium_max hours => MEDIUM
        // > medium_max hours            => HIGH
        'low_max_hours' => (float) env('CARGOTRACE_DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (float) env('CARGOTRACE_DELAY_MEDIUM_MAX_HOURS', 24),
    ],

    'statuses' => ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'],

    'exception_types' => [
        'CUSTOMS_HOLD', 'WEATHER_DELAY', 'PORT_CONGESTION',
        'DAMAGED', 'MISROUTED', 'DOCUMENTATION_ISSUE',
    ],
];
