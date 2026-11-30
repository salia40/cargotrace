<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_protected_pages(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/shipments')->assertRedirect(route('login'));
    }

    public function test_customer_cannot_open_other_customers_shipment(): void
    {
        $me = User::factory()->create();
        $theirs = Shipment::factory()->create();

        $this->actingAs($me)->get("/shipments/{$theirs->id}")->assertNotFound();
    }

    public function test_customer_cannot_access_admin_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/users')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/audit-logs')->assertForbidden();
    }

    public function test_operator_cannot_access_admin_pages(): void
    {
        $this->actingAs(User::factory()->operator()->create())->get('/users')->assertForbidden();
    }

    public function test_customer_cannot_post_shipment(): void
    {
        $this->actingAs(User::factory()->create())->post('/shipments', [])->assertForbidden();
    }

    public function test_admin_can_open_audit_logs(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/audit-logs')->assertOk();
    }
}
