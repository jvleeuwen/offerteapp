<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MileageLog;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_tenant_user_cannot_manage_users_or_other_organisations(): void
    {
        $orgA = Organisation::create(['name' => 'Bedrijf A', 'btw_exempt' => false]);
        $orgB = Organisation::create(['name' => 'Bedrijf B', 'btw_exempt' => false]);

        $regularUser = User::create([
            'name'                  => 'Gewone Gebruiker A',
            'email'                 => 'usera@test.nl',
            'password'              => bcrypt('password'),
            'organisation_id'       => $orgA->id,
            'is_platform_admin'     => false,
            'is_organisation_admin' => false,
        ]);

        $this->actingAs($regularUser, backpack_guard_name());

        $this->get(backpack_url('organisation'))->assertOk();
        $this->get(backpack_url("organisation/{$orgA->id}/edit"))->assertOk();

        $this->get(backpack_url("organisation/{$orgB->id}/edit"))->assertNotFound();
        $this->get(backpack_url('organisation/create'))->assertForbidden();
        $this->get(backpack_url('user'))->assertForbidden();
        $this->get(backpack_url('user/create'))->assertForbidden();
    }

    public function test_organisation_admin_can_manage_own_users_but_not_other_organisations(): void
    {
        $orgA = Organisation::create(['name' => 'Bedrijf A', 'prefix' => 'ORG-A', 'btw_exempt' => false]);
        $orgB = Organisation::create(['name' => 'Bedrijf B', 'prefix' => 'ORG-B', 'btw_exempt' => false]);

        $orgAdminA = User::create([
            'name'                  => 'Org Admin A',
            'email'                 => 'admina@test.nl',
            'password'              => bcrypt('password'),
            'organisation_id'       => $orgA->id,
            'is_platform_admin'     => false,
            'is_organisation_admin' => true,
        ]);

        $userB = User::create([
            'name'                  => 'User B',
            'email'                 => 'userb@test.nl',
            'password'              => bcrypt('password'),
            'organisation_id'       => $orgB->id,
            'is_platform_admin'     => false,
            'is_organisation_admin' => false,
        ]);

        $this->actingAs($orgAdminA, backpack_guard_name());

        $this->get(backpack_url('user'))->assertOk();
        $this->get(backpack_url('user/create'))->assertOk();

        $this->post(backpack_url('user'), [
            'organisation_id'       => $orgB->id,
            'name'                  => 'Nieuwe Collega A',
            'email'                 => 'collega@test.nl',
            'password'              => 'Geheim1234!',
            'is_platform_admin'     => 1,
            'is_organisation_admin' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email'             => 'collega@test.nl',
            'organisation_id'   => $orgA->id,
            'is_platform_admin' => false,
        ]);

        $this->get(backpack_url("user/{$userB->id}/edit"))->assertNotFound();
        $this->delete(backpack_url("user/{$userB->id}"))->assertNotFound();
    }

    public function test_platform_admin_cannot_access_private_tenant_data_or_reports(): void
    {
        $platformAdmin = User::create([
            'name'                  => 'Platform Admin',
            'email'                 => 'platform@test.nl',
            'password'              => bcrypt('password'),
            'organisation_id'       => null,
            'is_platform_admin'     => true,
            'is_organisation_admin' => false,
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

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::create([
            'name'              => 'Gebruiker A',
            'email'             => 'brute@test.nl',
            'password'          => bcrypt('juist-wachtwoord'),
            'is_platform_admin' => false,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post(backpack_url('login'), [
                'email'    => 'brute@test.nl',
                'password' => 'fout-wachtwoord-' . $i,
            ])->assertStatus(302);
        }

        $this->post(backpack_url('login'), [
            'email'    => 'brute@test.nl',
            'password' => 'fout-wachtwoord-6',
        ])->assertStatus(429);
    }

    public function test_all_crud_datatables_search_endpoints_and_prefix_uniqueness_work(): void
    {
        $org = Organisation::create(['name' => 'Test BV', 'prefix' => 'TST-1', 'btw_exempt' => false]);
        Organisation::create(['name' => 'Andere BV', 'prefix' => 'AND-2', 'btw_exempt' => false]);

        $orgAdmin = User::create([
            'name'                  => 'Org Admin',
            'email'                 => 'orgadmin@test.nl',
            'password'              => bcrypt('password'),
            'organisation_id'       => $org->id,
            'is_platform_admin'     => false,
            'is_organisation_admin' => true,
        ]);

        $customer = Customer::create(['organisation_id' => $org->id, 'company_name' => 'Klant X']);
        Product::create(['organisation_id' => $org->id, 'name' => 'Product X', 'unit_price' => 50, 'btw_percentage' => 21]);

        Quote::create([
            'organisation_id' => $org->id,
            'customer_id'     => $customer->id,
            'quote_number'    => 'TST-1-2026-001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'sent',
            'total'           => 121.00,
        ]);

        Order::create([
            'organisation_id' => $org->id,
            'customer_id'     => $customer->id,
            'order_number'    => 'TST-1-ORD-001',
            'order_date'      => now()->toDateString(),
            'payment_method'  => 'tikkie',
            'payment_status'  => 'paid',
            'total'           => 121.00,
        ]);

        MileageLog::create([
            'organisation_id' => $org->id,
            'customer_id'     => $customer->id,
            'trip_date'       => now()->toDateString(),
            'from_address'    => 'Adres 1',
            'to_address'      => 'Adres 2',
            'distance_km'     => 10,
            'rate_per_km'     => 0.23,
        ]);

        $this->actingAs($orgAdmin, backpack_guard_name());

        $this->post(backpack_url('quote/search'))->assertOk()->assertSee('TST-1-2026-001')->assertSee('Verzonden');
        $this->post(backpack_url('order/search'))->assertOk()->assertSee('TST-1-ORD-001')->assertSee('Tikkie');
        $this->post(backpack_url('customer/search'))->assertOk()->assertSee('Klant X');
        $this->post(backpack_url('product/search'))->assertOk()->assertSee('Product X');
        $this->post(backpack_url('mileage-log/search'))->assertOk()->assertSee('Adres 2');
        $this->post(backpack_url('organisation/search'))->assertOk()->assertSee('Test BV');
        $this->post(backpack_url('user/search'))->assertOk()->assertSee('Org Admin');

        $this->put(backpack_url("organisation/{$org->id}"), [
            'id'     => $org->id,
            'name'   => 'Test BV',
            'prefix' => 'AND-2',
        ])->assertSessionHasErrors(['prefix']);

        $this->put(backpack_url("organisation/{$org->id}"), [
            'id'     => $org->id,
            'name'   => 'Test BV',
            'prefix' => 'TST-99',
        ])->assertSessionHasNoErrors();
    }
}
