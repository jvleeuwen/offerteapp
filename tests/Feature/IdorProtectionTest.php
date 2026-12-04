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

class IdorProtectionTest extends TestCase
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
            'name'              => 'Gebruiker A',
            'email'             => 'usera@test.nl',
            'password'          => bcrypt('password'),
            'organisation_id'   => $this->orgA->id,
            'is_platform_admin' => false,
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

        $this->get(backpack_url("quote/{$this->quoteB->id}/edit"))->assertNotFound();
        $this->get(backpack_url("quote/{$this->quoteB->id}/pdf"))->assertNotFound();
        $this->get(backpack_url("quote/{$this->quoteB->id}/convert-to-order"))->assertNotFound();
        $this->get(backpack_url("order/{$this->orderB->id}/edit"))->assertNotFound();
        $this->get(backpack_url("customer/{$this->customerB->id}/edit"))->assertNotFound();
        $this->get(backpack_url("product/{$this->productB->id}/edit"))->assertNotFound();
        $this->get(backpack_url("mileage-log/{$this->mileageB->id}/edit"))->assertNotFound();

        $this->delete(backpack_url("quote/{$this->quoteB->id}"))->assertNotFound();
        $this->delete(backpack_url("order/{$this->orderB->id}"))->assertNotFound();
        $this->delete(backpack_url("customer/{$this->customerB->id}"))->assertNotFound();
        $this->delete(backpack_url("product/{$this->productB->id}"))->assertNotFound();
        $this->delete(backpack_url("mileage-log/{$this->mileageB->id}"))->assertNotFound();

        $this->assertDatabaseHas('quotes', ['id' => $this->quoteB->id]);
        $this->assertDatabaseHas('orders', ['id' => $this->orderB->id]);
        $this->assertDatabaseHas('customers', ['id' => $this->customerB->id]);
    }

    public function test_user_cannot_link_foreign_customer_or_order_in_orders_or_mileage(): void
    {
        $this->actingAs($this->userA, backpack_guard_name());

        $orderResponse = $this->post(backpack_url('order'), [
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
        $orderResponse->assertSessionHasErrors(['customer_id']);
        $this->assertDatabaseMissing('orders', ['organisation_id' => $this->orgA->id]);

        $mileageResponse = $this->post(backpack_url('mileage-log'), [
            'customer_id'   => $this->customerB->id,
            'order_id'      => $this->orderB->id,
            'trip_date'     => now()->toDateString(),
            'from_address'  => 'Kerkewijk 45, Veenendaal',
            'to_address'    => 'Industrieweg 12, Ede',
            'distance_km'   => 20,
            'rate_per_km'   => 0.23,
            'is_round_trip' => true,
        ]);
        $mileageResponse->assertSessionHasErrors(['customer_id', 'order_id']);
    }
}
