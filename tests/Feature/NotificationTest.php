<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporting_exception_notifies_customer_and_staff_but_not_the_actor(): void
    {
        $customer = User::factory()->create();
        $operator = User::factory()->operator()->create();
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        Sanctum::actingAs($operator);
        $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Held at customs',
        ])->assertCreated();

        $this->assertCount(1, $customer->fresh()->notifications);
        $this->assertCount(1, $admin->fresh()->notifications);
        $this->assertCount(0, $operator->fresh()->notifications);
        $this->assertSame('EXCEPTION_REPORTED', $customer->fresh()->notifications->first()->data['type']);
    }

    public function test_status_change_notifies_the_customer(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        Sanctum::actingAs(User::factory()->operator()->create());
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'status' => 'BOOKED', 'event_time' => now()->subHour()->toDateTimeString(), 'description' => 'Booked',
        ])->assertCreated();

        $this->assertSame('STATUS_CHANGED', $customer->fresh()->notifications->first()->data['type']);
    }

    public function test_becoming_delayed_notifies_once(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'expected_arrival' => now()->addDays(5),
            'current_eta' => now()->addDays(5),
        ]);

        Sanctum::actingAs(User::factory()->operator()->create());
        $payload = ['exception_type' => 'WEATHER_DELAY', 'description' => 'Storm', 'new_eta' => now()->addDays(5)->addHours(30)->toDateTimeString()];

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", $payload)->assertCreated();
        $this->postJson("/api/shipments/{$shipment->id}/exceptions", $payload)->assertCreated();

        $delays = $customer->fresh()->notifications->where('data.type', 'DELAY_DETECTED');
        $this->assertCount(1, $delays);
    }

    public function test_customer_only_sees_own_notifications_and_can_mark_read(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $mine = Shipment::factory()->create(['customer_id' => $me->id, 'shipment_number' => 'CT-2026-1111']);
        $theirs = Shipment::factory()->create(['customer_id' => $other->id, 'shipment_number' => 'CT-2026-2222']);

        $svc = app(NotificationService::class);
        $svc->notifyShipment($mine, 'TEST', 'Mine', 'Message for me', 'INFO', false, 0);
        $svc->notifyShipment($theirs, 'TEST', 'Theirs', 'Message for other', 'INFO', false, 0);

        $this->actingAs($me)->get('/notifications')->assertOk()->assertSee('CT-2026-1111')->assertDontSee('CT-2026-2222');

        $this->assertSame(1, $me->unreadNotifications()->count());
        $this->actingAs($me)->post('/notifications/read')->assertRedirect();
        $this->assertSame(0, $me->fresh()->unreadNotifications()->count());
    }
}
