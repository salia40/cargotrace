<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_customer_and_returns_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Jane', 'email' => 'jane@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertCreated()->assertJsonStructure(['user', 'token'])->assertJsonPath('user.role', 'customer');
    }

    public function test_valid_login_returns_token(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);

        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'password'])
            ->assertOk()->assertJsonStructure(['token']);
    }

    public function test_invalid_login_returns_422(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertStatus(422);
    }

    public function test_protected_endpoint_without_token_returns_401(): void
    {
        $this->getJson('/api/shipments')->assertUnauthorized();
    }
}
