<?php

namespace Tests\Unit;

use App\Models\Shipment;
use App\Services\EtaService;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    private function shipment(): Shipment
    {
        $s = new Shipment();
        $s->expected_arrival = now()->startOfHour();
        $s->current_eta = $s->expected_arrival;

        return $s;
    }

    public function test_on_schedule_when_eta_not_after_expected(): void
    {
        $s = $this->shipment();
        $r = (new EtaService())->evaluateDelay($s, $s->expected_arrival->copy());

        $this->assertFalse($r['is_delayed']);
        $this->assertSame('NONE', $r['severity']);
    }

    public function test_severity_bands_default_thresholds(): void
    {
        $s = $this->shipment();
        $svc = new EtaService();

        $this->assertSame('LOW', $svc->evaluateDelay($s, $s->expected_arrival->copy()->addHours(6))['severity']);
        $this->assertSame('MEDIUM', $svc->evaluateDelay($s, $s->expected_arrival->copy()->addHours(7))['severity']);
        $this->assertSame('MEDIUM', $svc->evaluateDelay($s, $s->expected_arrival->copy()->addHours(24))['severity']);
        $this->assertSame('HIGH', $svc->evaluateDelay($s, $s->expected_arrival->copy()->addHours(25))['severity']);
    }

    public function test_thresholds_are_configurable_per_group(): void
    {
        config(['cargotrace.delay.low_max_hours' => 12, 'cargotrace.delay.medium_max_hours' => 18]);
        $s = $this->shipment();
        $svc = new EtaService();

        $this->assertSame('LOW', $svc->evaluateDelay($s, $s->expected_arrival->copy()->addHours(10))['severity']);
        $this->assertSame('MEDIUM', $svc->evaluateDelay($s, $s->expected_arrival->copy()->addHours(15))['severity']);
        $this->assertSame('HIGH', $svc->evaluateDelay($s, $s->expected_arrival->copy()->addHours(19))['severity']);
    }
}
