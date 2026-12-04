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

class SecurityIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Organisation $orgA;
    private Organisation $orgB;
    private User $userA;
    private Customer $customerB;
    private Quote $quoteB;
    private Order $orderB;
    private Product $productB;
    private MileageLog $mileageB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orgA = Organisation::create(['name' => 'Bedrijf A', 'btw_exempt' => false]);
        $this->orgB = Organisation::create(['name' => 'Bedrijf B', 'btw_exempt' => false]);

        $this->userA = User::create([
            'name'            => 'Gebruiker A',
            'email'           => 'usera@test.nl',
            'password'        => bcrypt('password'),
            'organisation_id' => $this->orgA->id,
            'is_platform_admin'  => false,
        ]);

        $this->customerB = Customer::create([
            'organisation_id' => $this->orgB->id,
            'company_name'    => 'Geheime Klant B',
        ]);

        $this->productB = Product::create([
            'organisation_id' => $this->orgB->id,
            'name'            => 'Geheim Product B',
            'unit_price'      => 150.00,
            'btw_percentage'  => 21,
        ]);

        $this->quoteB = Quote::create([
            'organisation_id' => $this->orgB->id,
            'customer_id'     => $this->customerB->id,
            'quote_number'    => 'B-2026-001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'accepted',
        ]);

        $this->orderB = Order::create([
            'organisation_id' => $this->orgB->id,
            'customer_id'     => $this->customerB->id,
            'order_number'    => 'B-ORD-001',
            'order_date'      => now()->toDateString(),
            'payment_method'  => 'tikkie',
            'payment_status'  => 'paid',
        ]);

        $this->mileageB = MileageLog::create([
            'organisation_id' => $this->orgB->id,
            'trip_date'       => now()->toDateString(),
            'from_address'    => 'Adres B1',
            'to_address'      => 'Adres B2',
            'distance_km'     => 25,
            'rate_per_km'     => 0.23,
        ]);
    }

    public function test_user_cannot_view_edit_or_delete_another_organisations_records(): void
    {
        $this->actingAs($this->userA, backpack_guard_name());

        // Offertes & PDF & Omzetten naar order van Org B moeten 404 geven door Global Scope
        $this->get(backpack_url("quote/{$this->quoteB->id}/edit"))->assertNotFound();
        $this->get(backpack_url("quote/{$this->quoteB->id}/pdf"))->assertNotFound();
        $this->get(backpack_url("quote/{$this->quoteB->id}/convert-to-order"))->assertNotFound();

        // Orders, Klanten, Producten en Kilometers van Org B moeten 404 geven
        $this->get(backpack_url("order/{$this->orderB->id}/edit"))->assertNotFound();
        $this->get(backpack_url("customer/{$this->customerB->id}/edit"))->assertNotFound();
        $this->get(backpack_url("product/{$this->productB->id}/edit"))->assertNotFound();
        $this->get(backpack_url("mileage-log/{$this->mileageB->id}/edit"))->assertNotFound();
    }

    public function test_user_cannot_create_order_with_customer_from_another_organisation(): void
    {
        $response = $this->actingAs($this->userA, backpack_guard_name())
            ->post(backpack_url('order'), [
                'organisation_id' => $this->orgB->id,
                'customer_id'     => $this->customerB->id,
                'order_number'    => 'HACK-001',
                'order_date'      => now()->toDateString(),
                'payment_method'  => 'tikkie',
                'payment_status'  => 'paid',
                'items'           => [
                    ['description' => 'Test', 'quantity' => 1, 'unit_price' => 50, 'btw_percentage' => 21],
                ],
            ]);

        $response->assertSessionHasErrors(['customer_id']);
        $this->assertDatabaseMissing('orders', ['organisation_id' => $this->orgA->id]);
    }

    public function test_non_platform_admin_can_only_edit_own_organisation_and_cannot_manage_users(): void
    {
        $this->actingAs($this->userA, backpack_guard_name());

        // Mag eigen organisatie-instellingen bekijken en bewerken
        $this->get(backpack_url('organisation'))->assertOk();
        $this->get(backpack_url("organisation/{$this->orgA->id}/edit"))->assertOk();

        // Mag geen andere organisatie bewerken, geen nieuwe aanmaken en geen gebruikers beheren
        $this->get(backpack_url("organisation/{$this->orgB->id}/edit"))->assertNotFound();
        $this->get(backpack_url('organisation/create'))->assertForbidden();
        $this->get(backpack_url('user'))->assertForbidden();
        $this->get(backpack_url('user/create'))->assertForbidden();
    }

    public function test_guest_is_redirected_from_all_admin_routes(): void
    {
        $this->get(backpack_url('dashboard'))->assertRedirect(backpack_url('login'));
        $this->get(backpack_url('quote'))->assertRedirect(backpack_url('login'));
        $this->get(backpack_url('order'))->assertRedirect(backpack_url('login'));
        $this->get(backpack_url('reports/btw'))->assertRedirect(backpack_url('login'));
        $this->get(backpack_url('reports/btw/export'))->assertRedirect(backpack_url('login'));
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

        // Can manage organisations and users
        $this->get(backpack_url('organisation'))->assertOk();
        $this->get(backpack_url('user'))->assertOk();

        // Cannot access private tenant records or financial reports
        $this->get(backpack_url('quote'))->assertForbidden();
        $this->get(backpack_url('order'))->assertForbidden();
        $this->get(backpack_url('customer'))->assertForbidden();
        $this->get(backpack_url('product'))->assertForbidden();
        $this->get(backpack_url('mileage-log'))->assertForbidden();
        $this->get(backpack_url('reports/btw'))->assertForbidden();
        $this->get(backpack_url('reports/btw/export'))->assertForbidden();
    }
}
