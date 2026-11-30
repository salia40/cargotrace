<?php

namespace Tests\Feature\Api;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use RefreshDatabase;

    private function payload(User $customer): array
    {
        return [
            'customer_id' => $customer->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'origin_location_id' => Location::factory()->create()->id,
            'destination_location_id' => Location::factory()->create()->id,
            'cargo_type' => 'FCL 40ft',
            'weight' => 5000,
            'volume' => 30,
            'expected_departure' => now()->addDay()->toDateTimeString(),
            'expected_arrival' => now()->addDays(10)->toDateTimeString(),
        ];
    }

    public function test_operator_can_create_shipment_with_created_status(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $customer = User::factory()->create();

        $this->postJson('/api/shipments', $this->payload($customer))
            ->assertCreated()
            ->assertJsonPath('data.current_status', 'CREATED');

        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_validation_errors_return_422(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson('/api/shipments', [])->assertStatus(422)->assertJsonValidationErrors(['customer_id', 'carrier_id', 'cargo_type']);
    }

    public function test_arrival_must_be_after_departure(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $p = $this->payload(User::factory()->create());
        $p['expected_arrival'] = now()->subDay()->toDateTimeString();

        $this->postJson('/api/shipments', $p)->assertStatus(422)->assertJsonValidationErrors(['expected_arrival']);
    }

    public function test_customer_cannot_create_shipment(): void
    {
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);

        $this->postJson('/api/shipments', $this->payload($customer))->assertForbidden();
    }

    public function test_customer_only_sees_own_shipments(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $mine = Shipment::factory()->create(['customer_id' => $me->id]);
        $theirs = Shipment::factory()->create(['customer_id' => $other->id]);

        Sanctum::actingAs($me);

        $this->getJson('/api/shipments')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/shipments/{$mine->id}")->assertOk();
        $this->getJson("/api/shipments/{$theirs->id}")->assertNotFound();
        $this->getJson("/api/shipments/{$theirs->id}/tracking")->assertNotFound();
    }

    public function test_staff_sees_all_and_filters_by_status_and_search(): void
    {
        Shipment::factory()->create(['shipment_number' => 'CT-2026-1111', 'current_status' => 'BOOKED']);
        Shipment::factory()->create(['shipment_number' => 'CT-2026-2222', 'current_status' => 'CREATED']);
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->getJson('/api/shipments')->assertJsonCount(2, 'data');
        $this->getJson('/api/shipments?status=BOOKED')->assertJsonCount(1, 'data');
        $this->getJson('/api/shipments?search=2222')->assertJsonCount(1, 'data');
    }

    public function test_only_admin_can_delete(): void
    {
        $shipment = Shipment::factory()->create();

        Sanctum::actingAs(User::factory()->operator()->create());
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertNoContent();
        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }

    public function test_status_cannot_be_forced_through_update(): void
    {
        $shipment = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->patchJson("/api/shipments/{$shipment->id}", ['current_status' => 'DELIVERED', 'cargo_type' => 'Changed'])
            ->assertOk();

        $this->assertSame('CREATED', $shipment->fresh()->current_status);
        $this->assertSame('Changed', $shipment->fresh()->cargo_type);
    }
}
