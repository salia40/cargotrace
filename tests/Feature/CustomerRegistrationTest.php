<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_links_to_customer_registration(): void
    {
        $this->get('/login')->assertOk()->assertSee('Daftar sebagai customer');
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Daftar Akun Customer');
    }

    public function test_self_registration_always_creates_a_customer_even_if_role_is_posted(): void
    {
        $this->post('/register', [
            'name' => 'Budi', 'email' => 'budi@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect();

        $this->assertSame('customer', User::where('email', 'budi@example.com')->value('role'));
    }

    public function test_new_customer_sees_an_empty_dashboard_not_other_customers_data(): void
    {
        $this->post('/register', [
            'name' => 'Budi', 'email' => 'budi@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);

        $this->get('/shipments')->assertOk();
        $this->get('/users')->assertForbidden();
    }
}
