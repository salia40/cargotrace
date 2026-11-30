<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\Carbon;

class EtaService
{
    /**
     * Deterministic delay rule (no AI/ML):
     *   delay = current ETA - expected arrival (hours)
     *   delay <= min_hours                  => on schedule
     *   0 .. low_max_hours                  => LOW
     *   > low_max .. medium_max_hours       => MEDIUM
     *   > medium_max_hours                  => HIGH
     * Thresholds come from config/cargotrace.php (per-group parameters).
     */
    public function evaluateDelay(Shipment $shipment, ?Carbon $newEta = null): array
    {
        $expected = $shipment->expected_arrival;
        $eta = $newEta ?? $shipment->current_eta ?? $expected;

        $minHours = (float) config('cargotrace.delay.min_hours', 0);
        $lowMax = (float) config('cargotrace.delay.low_max_hours', 6);
        $mediumMax = (float) config('cargotrace.delay.medium_max_hours', 24);

        $delayHours = ($eta && $expected)
            ? ($eta->getTimestamp() - $expected->getTimestamp()) / 3600
            : 0.0;

        if ($delayHours <= 0 || $delayHours <= $minHours) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0,
                'severity' => 'NONE',
                'reason' => 'On schedule',
                'thresholds' => compact('minHours', 'lowMax', 'mediumMax'),
            ];
        }

        $severity = match (true) {
            $delayHours <= $lowMax => 'LOW',
            $delayHours <= $mediumMax => 'MEDIUM',
            default => 'HIGH',
        };

        $rounded = (int) round($delayHours);

        return [
            'is_delayed' => true,
            'delay_hours' => $rounded,
            'severity' => $severity,
            'reason' => "Current ETA exceeds expected arrival by {$rounded} hours "
                ."(LOW <= {$lowMax}h, MEDIUM <= {$mediumMax}h, HIGH > {$mediumMax}h).",
            'thresholds' => compact('minHours', 'lowMax', 'mediumMax'),
        ];
    }

    public function syncShipmentEta(Shipment $shipment, Carbon $newEta): Shipment
    {
        $evaluation = $this->evaluateDelay($shipment, $newEta);
        $wasDelayed = (bool) $shipment->is_delayed;

        $shipment->update([
            'current_eta' => $newEta,
            'is_delayed' => $evaluation['is_delayed'],
            'delay_severity' => $evaluation['severity'],
        ]);

        $shipment = $shipment->fresh();

        // Notify only when a shipment BECOMES delayed (not on every ETA update).
        if (! $wasDelayed && $evaluation['is_delayed']) {
            app(NotificationService::class)->notifyShipment(
                $shipment,
                'DELAY_DETECTED',
                'Keterlambatan terdeteksi',
                "Pengiriman {$shipment->shipment_number} diperkirakan terlambat {$evaluation['delay_hours']} jam (tingkat {$evaluation['severity']}).",
                $evaluation['severity']
            );
        }

        return $shipment;
    }
}
