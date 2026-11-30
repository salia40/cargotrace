<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShipments;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase, CreatesShipments;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
    }

    public function test_customer_cannot_open_admin_pages(): void
    {
        $this->actingAs($this->makeUser('customer'));

        $this->get('/users')->assertForbidden();
        $this->get('/audit-logs')->assertForbidden();
    }

    public function test_operator_cannot_open_admin_only_pages(): void
    {
        $this->actingAs($this->makeUser('operator'));

        $this->get('/users')->assertForbidden();
    }

    public function test_customer_cannot_create_shipment_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $this->actingAs($customer);

        $this->post('/shipments', $this->shipmentPayload($customer))->assertForbidden();
    }
}
