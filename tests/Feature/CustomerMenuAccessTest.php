<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerMenuAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_open_reports_carriers_or_locations(): void
    {
        $customer = User::factory()->create();

        foreach (['/reports', '/reports/print', '/reports/export', '/carriers', '/locations'] as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
    }

    public function test_customer_sidebar_does_not_show_staff_menus(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Laporan')
            ->assertDontSee('Perusahaan Pengiriman')
            ->assertDontSee('Lokasi & Fasilitas');
    }

    public function test_staff_can_open_reports_carriers_and_locations(): void
    {
        $operator = User::factory()->operator()->create();

        foreach (['/reports', '/carriers', '/locations'] as $url) {
            $this->actingAs($operator)->get($url)->assertOk();
        }

        $this->actingAs($operator)->get('/dashboard')
            ->assertSee('Laporan')
            ->assertSee('Perusahaan Pengiriman');
    }
}
