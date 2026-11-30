<?php

namespace Tests\Feature\Api;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingAndExceptionTest extends TestCase
{
    use RefreshDatabase;

    private function event(string $status, $time = null): array
    {
        return [
            'status' => $status,
            'event_time' => ($time ?? now()->subHour())->toDateTimeString(),
            'description' => "Moved to {$status}",
        ];
    }

    public function test_valid_transition_adds_event_and_updates_status(): void
    {
        $shipment = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('BOOKED'))->assertCreated();

        $this->assertSame('BOOKED', $shipment->fresh()->current_status);
    }

    public function test_invalid_transition_is_rejected_with_422(): void
    {
        $shipment = Shipment::factory()->create(); // CREATED
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('IN_TRANSIT'))
            ->assertStatus(422)->assertJsonValidationErrors(['status']);

        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_delivered_is_terminal(): void
    {
        $shipment = Shipment::factory()->status('DELIVERED')->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('CREATED'))->assertStatus(422);
    }

    public function test_event_time_cannot_be_earlier_than_previous_event(): void
    {
        $shipment = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('BOOKED', now()->subHour()))->assertCreated();
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('PICKED_UP', now()->subHours(5)))
            ->assertStatus(422)->assertJsonValidationErrors(['event_time']);
    }

    public function test_timeline_is_chronological_and_old_events_are_kept(): void
    {
        $shipment = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('BOOKED', now()->subHours(3)));
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('PICKED_UP', now()->subHours(2)));

        $this->getJson("/api/shipments/{$shipment->id}/tracking")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'BOOKED')
            ->assertJsonPath('data.1.status', 'PICKED_UP');
    }

    public function test_customer_cannot_add_tracking_event(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);
        Sanctum::actingAs($customer);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('BOOKED'))->assertForbidden();
    }

    public function test_reporting_exception_with_new_eta_flags_delay_high(): void
    {
        $shipment = Shipment::factory()->create(['expected_arrival' => now()->addDays(5), 'current_eta' => now()->addDays(5)]);
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Held at customs',
            'new_eta' => now()->addDays(5)->addHours(30)->toDateTimeString(),
        ])->assertCreated()->assertJsonPath('data.status', 'OPEN');

        $shipment->refresh();
        $this->assertTrue($shipment->is_delayed);
        $this->assertSame('HIGH', $shipment->delay_severity);
    }

    public function test_exception_lifecycle_and_resolved_timestamp(): void
    {
        $shipment = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'WEATHER_DELAY', 'description' => 'Storm',
        ])->json('data.id');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'INVESTIGATING'])->assertOk();
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED'])->assertOk()->assertJsonPath('data.status', 'RESOLVED');
        $this->assertNotNull(\App\Models\ShipmentException::find($id)->resolved_at);

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'OPEN'])->assertStatus(422);
    }

    public function test_invalid_exception_type_returns_422(): void
    {
        $shipment = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['exception_type' => 'NOPE', 'description' => 'x'])
            ->assertStatus(422);
    }
}
