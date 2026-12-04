<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Organisation;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_platform_admin_can_only_edit_own_organisation_and_cannot_manage_users(): void
    {
        $orgA = Organisation::create(['name' => 'Bedrijf A', 'btw_exempt' => false]);
        $orgB = Organisation::create(['name' => 'Bedrijf B', 'btw_exempt' => false]);

        $userA = User::create([
            'name'              => 'Gebruiker A',
            'email'             => 'usera@test.nl',
            'password'          => bcrypt('password'),
            'organisation_id'   => $orgA->id,
            'is_platform_admin' => false,
        ]);

        $this->actingAs($userA, backpack_guard_name());

        $this->get(backpack_url('organisation'))->assertOk();
        $this->get(backpack_url("organisation/{$orgA->id}/edit"))->assertOk();

        $this->get(backpack_url("organisation/{$orgB->id}/edit"))->assertNotFound();
        $this->get(backpack_url('organisation/create'))->assertForbidden();
        $this->get(backpack_url('user'))->assertForbidden();
        $this->get(backpack_url('user/create'))->assertForbidden();
    }

    public function test_platform_admin_cannot_access_private_tenant_data_or_reports(): void
    {
        $platformAdmin = User::create([
            'name'              => 'Platform Admin',
            'email'             => 'platform@test.nl',
            'password'          => bcrypt('password'),
            'organisation_id'   => null,
            'is_platform_admin' => true,
        ]);

        $this->actingAs($platformAdmin, backpack_guard_name());

        $this->get(backpack_url('organisation'))->assertOk();
        $this->get(backpack_url('user'))->assertOk();

        $this->get(backpack_url('quote'))->assertForbidden();
        $this->get(backpack_url('order'))->assertForbidden();
        $this->get(backpack_url('customer'))->assertForbidden();
        $this->get(backpack_url('product'))->assertForbidden();
        $this->get(backpack_url('mileage-log'))->assertForbidden();
        $this->get(backpack_url('reports/btw'))->assertForbidden();
        $this->get(backpack_url('reports/btw/export'))->assertForbidden();
    }

    public function test_guest_is_redirected_from_all_admin_routes(): void
    {
        $this->get(backpack_url('dashboard'))->assertRedirect(backpack_url('login'));
        $this->get(backpack_url('quote'))->assertRedirect(backpack_url('login'));
        $this->get(backpack_url('order'))->assertRedirect(backpack_url('login'));
        $this->get(backpack_url('reports/btw'))->assertRedirect(backpack_url('login'));
        $this->get(backpack_url('reports/btw/export'))->assertRedirect(backpack_url('login'));
    }

    public function test_dashboard_renders_cleanly_with_quotes_and_badges(): void
    {
        $orgA = Organisation::create(['name' => 'Bedrijf A', 'btw_exempt' => false]);
        $userA = User::create([
            'name'              => 'Gebruiker A',
            'email'             => 'usera@test.nl',
            'password'          => bcrypt('password'),
            'organisation_id'   => $orgA->id,
            'is_platform_admin' => false,
        ]);
        $customerA = Customer::create([
            'organisation_id' => $orgA->id,
            'company_name'    => 'Klant A',
        ]);

        Quote::create([
            'organisation_id' => $orgA->id,
            'customer_id'     => $customerA->id,
            'quote_number'    => 'A-2026-001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'sent',
            'total'           => 250.00,
        ]);

        $this->actingAs($userA, backpack_guard_name());

        $this->get(backpack_url('dashboard'))
            ->assertOk()
            ->assertSee('A-2026-001')
            ->assertSee('Verzonden');
    }
}
