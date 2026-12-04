<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Organisation;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class QuoteSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = ['draft', 'sent', 'accepted', 'rejected'];

        foreach (Organisation::all() as $org) {
            $customers = Customer::where('organisation_id', $org->id)->get();
            $products = Product::where('organisation_id', $org->id)->get();
            $user = User::where('organisation_id', $org->id)->first() ?? User::first();

            if ($customers->isEmpty() || $products->isEmpty()) {
                continue;
            }

            for ($i = 1; $i <= 8; $i++) {
                $customer = $customers->random();
                $status = $statuses[($i - 1) % count($statuses)];
                $quoteNumber = ($org->prefix ?? 'OFF-') . '2026-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
                $quoteDate = now()->subDays(rand(5, 180));

                $quote = Quote::firstOrCreate(
                    ['organisation_id' => $org->id, 'quote_number' => $quoteNumber],
                    [
                        'customer_id' => $customer->id,
                        'user_id' => $user?->id,
                        'quote_date' => $quoteDate,
                        'valid_until' => (clone $quoteDate)->addDays(30),
                        'status' => $status,
                        'subtotal' => 0,
                        'btw_total' => 0,
                        'total' => 0,
                        'notes' => $i % 3 === 0 && ! $org->btw_exempt
                            ? 'BTW verlegd naar afnemer (art. 12 lid 5 Wet OB).'
                            : 'Standaard offerte.',
                    ]
                );

                // Voeg 1 tot 3 willekeurige offerte-regels toe als deze nog niet bestaan
                if ($quote->items()->count() === 0) {
                    $subtotal = 0;
                    $btwTotal = 0;
                    $itemCount = rand(1, 3);

                    for ($j = 0; $j < $itemCount; $j++) {
                        $product = $products->random();
                        $qty = rand(1, 16);
                        $unitPrice = $product->unit_price ?? rand(45, 350);
                        $btwPercentage = $org->btw_exempt ? 0 : $product->btw_percentage;

                        // Forceer BTW-verlegd (0%) bij elke 3e offerte voor niet-vrijgestelde bedrijven
                        if ($i % 3 === 0 && ! $org->btw_exempt) {
                            $btwPercentage = 0;
                        }

                        $lineTotal = round($qty * $unitPrice, 2);
                        $lineBtw = round($lineTotal * ($btwPercentage / 100), 2);

                        QuoteItem::create([
                            'quote_id' => $quote->id,
                            'product_id' => $product->id,
                            'description' => $product->name . ($btwPercentage === 0 && ! $org->btw_exempt ? ' (BTW verlegd)' : ''),
                            'quantity' => $qty,
                            'unit_price' => $unitPrice,
                            'btw_percentage' => $btwPercentage,
                            'line_total' => $lineTotal,
                        ]);

                        $subtotal += $lineTotal;
                        $btwTotal += $lineBtw;
                    }

                    $quote->update([
                        'subtotal' => $subtotal,
                        'btw_total' => $btwTotal,
                        'total' => $subtotal + $btwTotal,
                    ]);
                }
            }
        }
    }
}
