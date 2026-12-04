<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MileageLog;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfferteOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_organisations_cannot_see_each_others_quotes_and_orders(): void
    {
        $orgA = Organisation::create(['name' => 'Studio Zonnestraal', 'btw_exempt' => true]);
        $orgB = Organisation::create(['name' => 'Veluwe Techniek B.V.', 'btw_exempt' => false]);

        $userA = User::create([
            'name'            => 'Medewerker Zonnestraal',
            'email'           => 'zonnestraal@example.test',
            'password'        => bcrypt('password'),
            'organisation_id' => $orgA->id,
            'is_super_admin'  => false,
        ]);

        $userB = User::create([
            'name'            => 'Medewerker Veluwe',
            'email'           => 'veluwe@example.test',
            'password'        => bcrypt('password'),
            'organisation_id' => $orgB->id,
            'is_super_admin'  => false,
        ]);

        $customerA = Customer::create(['organisation_id' => $orgA->id, 'company_name' => 'Bakkerij De Korenaar']);
        $customerB = Customer::create(['organisation_id' => $orgB->id, 'company_name' => 'Van Dijk Vastgoed']);

        Quote::create([
            'organisation_id' => $orgA->id,
            'customer_id'     => $customerA->id,
            'quote_number'    => 'STU-20261204-0001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'draft',
        ]);

        Quote::create([
            'organisation_id' => $orgB->id,
            'customer_id'     => $customerB->id,
            'quote_number'    => 'VEL-20261204-0001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'draft',
        ]);

        $this->actingAs($userA, backpack_guard_name());
        $this->assertEquals(1, Quote::count());
        $this->assertEquals('STU-20261204-0001', Quote::first()->quote_number);

        $this->actingAs($userB, backpack_guard_name());
        $this->assertEquals(1, Quote::count());
        $this->assertEquals('VEL-20261204-0001', Quote::first()->quote_number);
    }

    public function test_quote_calculates_totals_correctly(): void
    {
        $org = Organisation::create(['name' => 'Veluwe Techniek B.V.', 'btw_exempt' => false]);
        $customer = Customer::create(['organisation_id' => $org->id, 'company_name' => 'Klant Noord']);

        $quote = Quote::create([
            'organisation_id' => $org->id,
            'customer_id'     => $customer->id,
            'quote_number'    => 'VEL-20261204-0001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'draft',
        ]);

        $quote->items()->create([
            'description'    => 'Montagewerk',
            'quantity'       => 2,
            'unit_price'     => 100.00,
            'btw_percentage' => 21,
        ]);

        $quote->refresh();
        $this->assertEquals(200.00, (float) $quote->subtotal);
        $this->assertEquals(42.00, (float) $quote->btw_total);
        $this->assertEquals(242.00, (float) $quote->total);
    }

    public function test_direct_tikkie_order_and_mileage_deduction_work(): void
    {
        $org = Organisation::create([
            'name'                   => 'Studio Zonnestraal',
            'btw_exempt'             => true,
            'auto_calculate_mileage' => true,
            'mileage_rate'           => 0.23,
        ]);

        $order = Order::create([
            'organisation_id' => $org->id,
            'order_number'    => 'STU-ORD-20261204-0001',
            'order_date'      => now()->toDateString(),
            'payment_method'  => 'tikkie',
            'payment_status'  => 'paid',
        ]);

        $order->items()->create([
            'description'    => 'Behandeling op locatie',
            'quantity'       => 1,
            'unit_price'     => 75.00,
            'btw_percentage' => 0,
        ]);

        $order->refresh();
        $this->assertEquals(75.00, (float) $order->total);

        $log = MileageLog::create([
            'organisation_id' => $org->id,
            'order_id'        => $order->id,
            'trip_date'       => now()->toDateString(),
            'from_address'    => 'Stationsstraat 12, 3811 KH Amersfoort',
            'to_address'      => 'Oudegracht 114, 3511 AW Utrecht',
            'is_round_trip'   => true,
            'distance_km'     => 48.00,
            'rate_per_km'     => 0.23,
        ]);

        $this->assertEquals(11.04, (float) $log->total_deduction);
    }
}
