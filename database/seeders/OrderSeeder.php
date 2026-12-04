<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Organisation;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $paymentMethods = ['tikkie', 'pin', 'contant', 'overboeking'];

        foreach (Organisation::all() as $org) {
            $customers = Customer::where('organisation_id', $org->id)->get();
            $products = Product::where('organisation_id', $org->id)->get();
            $acceptedQuote = Quote::where('organisation_id', $org->id)->where('status', 'accepted')->first();
            $user = User::where('organisation_id', $org->id)->first() ?? User::first();

            if ($customers->isEmpty() || $products->isEmpty()) {
                continue;
            }

            // Maak 12 orders per organisatie aan zodat elke betaalmethode meerdere keren voorkomt
            for ($i = 1; $i <= 12; $i++) {
                $method = $paymentMethods[($i - 1) % count($paymentMethods)];
                $status = $i <= 9 ? 'paid' : 'open'; // 9 betaald, 3 nog openstaand
                $isBtwVerlegd = ($i % 4 === 0 && ! $org->btw_exempt); // Elke 4e order is BTW verlegd
                $orderNumber = ($org->prefix ?? 'ORD-') . 'ORD-2026-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);

                $order = Order::firstOrCreate(
                    ['organisation_id' => $org->id, 'order_number' => $orderNumber],
                    [
                        'customer_id' => $customers->random()->id,
                        'quote_id' => $i === 1 ? $acceptedQuote?->id : null,
                        'user_id' => $user?->id,
                        'order_date' => now()->subDays(rand(1, 200)),
                        'payment_method' => $method,
                        'payment_status' => $status,
                        'subtotal' => 0,
                        'btw_total' => 0,
                        'total' => 0,
                        'notes' => $isBtwVerlegd ? 'BTW verlegd naar opdrachtgever' : null,
                    ]
                );

                if ($order->items()->count() === 0) {
                    $subtotal = 0;
                    $btwTotal = 0;
                    $itemCount = rand(1, 3);

                    for ($j = 0; $j < $itemCount; $j++) {
                        $product = $products->random();
                        $qty = rand(1, 12);
                        $unitPrice = $product->unit_price ?? rand(35, 295);
                        $btwPercentage = ($org->btw_exempt || $isBtwVerlegd) ? 0 : $product->btw_percentage;

                        $lineTotal = round($qty * $unitPrice, 2);
                        $lineBtw = round($lineTotal * ($btwPercentage / 100), 2);

                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $product->id,
                            'description' => $product->name . ($isBtwVerlegd ? ' (BTW verlegd)' : ''),
                            'quantity' => $qty,
                            'unit_price' => $unitPrice,
                            'btw_percentage' => $btwPercentage,
                            'line_total' => $lineTotal,
                        ]);

                        $subtotal += $lineTotal;
                        $btwTotal += $lineBtw;
                    }

                    $order->update([
                        'subtotal' => $subtotal,
                        'btw_total' => $btwTotal,
                        'total' => $subtotal + $btwTotal,
                    ]);
                }
            }
        }
    }
}
