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

class CrudSmokeLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_tenant_crud_pages_forms_and_actions_render_and_save_cleanly(): void
    {
        $org = Organisation::create([
            'name'                   => 'Veluwe Smoke B.V.',
            'prefix'                 => 'VSM-1',
            'primary_color'          => '#1e293b',
            'secondary_color'        => '#3b82f6',
            'btw_exempt'             => false,
            'auto_calculate_mileage' => false,
            'mileage_rate'           => 0.23,
        ]);

        $orgAdmin = User::create([
            'name'                  => 'Jan Smoke',
            'email'                 => 'smoke@veluwe.test',
            'password'              => bcrypt('password'),
            'organisation_id'       => $org->id,
            'is_platform_admin'     => false,
            'is_organisation_admin' => true,
        ]);

        $this->actingAs($orgAdmin, backpack_guard_name());

        // 1. Klant aanmaken & bewerken
        $this->get(backpack_url('customer/create'))->assertOk();
        $this->post(backpack_url('customer'), [
            'company_name' => 'Smoke Klant B.V.',
            'email'        => 'klant@smoke.test',
            'address'      => 'Hoofdstraat 1',
            'postal_code'  => '3901 AA',
            'city'         => 'Veenendaal',
        ])->assertRedirect();
        $customer = Customer::firstOrFail();
        $this->get(backpack_url("customer/{$customer->id}/edit"))->assertOk();

        // 2. Product aanmaken & bewerken
        $this->get(backpack_url('product/create'))->assertOk();
        $this->post(backpack_url('product'), [
            'name'           => 'Smoke Uurtarief',
            'unit_price'     => 85.00,
            'btw_percentage' => 21,
        ])->assertRedirect();
        $product = Product::firstOrFail();
        $this->get(backpack_url("product/{$product->id}/edit"))->assertOk();

        // 3. Offerte aanmaken, bewerken & PDF genereren
        $this->get(backpack_url('quote/create'))->assertOk();
        $this->post(backpack_url('quote'), [
            'customer_id'  => $customer->id,
            'quote_number' => 'TEMP',
            'quote_date'   => now()->toDateString(),
            'status'       => 'sent',
            'items'        => [
                [
                    'product_id'     => $product->id,
                    'description'    => 'Smoke Uurtarief',
                    'quantity'       => 2,
                    'unit_price'     => 85.00,
                    'btw_percentage' => 21,
                ],
            ],
        ])->assertRedirect();
        $quote = Quote::firstOrFail();
        $this->get(backpack_url("quote/{$quote->id}/edit"))->assertOk();
        $this->get(backpack_url("quote/{$quote->id}/pdf"))->assertOk();

        // 4. Order aanmaken & bewerken
        $this->get(backpack_url('order/create'))->assertOk();
        $this->post(backpack_url('order'), [
            'customer_id'    => $customer->id,
            'order_number'   => 'TEMP-ORD',
            'order_date'     => now()->toDateString(),
            'payment_method' => 'tikkie',
            'payment_status' => 'paid',
            'items'          => [
                [
                    'product_id'     => $product->id,
                    'description'    => 'Smoke Uurtarief',
                    'quantity'       => 1,
                    'unit_price'     => 85.00,
                    'btw_percentage' => 21,
                ],
            ],
        ])->assertRedirect();
        $order = Order::firstOrFail();
        $this->get(backpack_url("order/{$order->id}/edit"))->assertOk();

        // 5. Kilometerregistratie aanmaken & bewerken
        $this->get(backpack_url('mileage-log/create'))->assertOk();
        $this->post(backpack_url('mileage-log'), [
            'customer_id'   => $customer->id,
            'trip_date'     => now()->toDateString(),
            'from_address'  => 'Kerkewijk 45, Veenendaal',
            'to_address'    => 'Hoofdstraat 1, Veenendaal',
            'distance_km'   => 12.5,
            'rate_per_km'   => 0.23,
            'is_round_trip' => true,
        ])->assertRedirect();
        $mileage = MileageLog::firstOrFail();
        $this->get(backpack_url("mileage-log/{$mileage->id}/edit"))->assertOk();

        // 6. Dashboard, Mijn Organisatie & Gebruikersbeheer als Organisatie Admin
        $this->get(backpack_url('dashboard'))->assertOk()->assertSee($quote->quote_number)->assertSee($order->order_number);
        $this->get(backpack_url("organisation/{$org->id}/edit"))->assertOk();
        $this->get(backpack_url("user/{$orgAdmin->id}/edit"))->assertOk();
    }

    public function test_all_platform_admin_pages_and_forms_render_cleanly(): void
    {
        $org = Organisation::create(['name' => 'Tenant B.V.', 'prefix' => 'TEN-1']);
        $platformAdmin = User::create([
            'name'                  => 'Platform Admin',
            'email'                 => 'platform@smoke.test',
            'password'              => bcrypt('password'),
            'organisation_id'       => null,
            'is_platform_admin'     => true,
            'is_organisation_admin' => false,
        ]);

        $this->actingAs($platformAdmin, backpack_guard_name());

        $this->get(backpack_url('dashboard'))->assertOk()->assertSee('Tenant B.V.');
        $this->get(backpack_url('organisation/create'))->assertOk();
        $this->get(backpack_url("organisation/{$org->id}/edit"))->assertOk();
        $this->post(backpack_url('organisation/search'))->assertOk()->assertSee('Tenant B.V.');

        $this->get(backpack_url('user/create'))->assertOk();
        $this->get(backpack_url("user/{$platformAdmin->id}/edit"))->assertOk();
        $this->post(backpack_url('user/search'))->assertOk()->assertSee('Platform Admin');
    }
}
