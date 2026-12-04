<?php

namespace Database\Seeders;

use App\Models\Organisation;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Organisation::all() as $org) {
            if ($org->btw_exempt) {
                // Producten voor organisatie met BTW-vrijstelling (altijd 0%)
                $products = [
                    [
                        'name' => '1-op-1 Business Coaching (Vrijgesteld van BTW)',
                        'description' => 'Sessie van 60 minuten (vrijgesteld van OB)',
                        'unit_price' => 95.00,
                        'btw_percentage' => 0,
                    ],
                    [
                        'name' => 'Strategiedag op locatie (Vrijgesteld van BTW)',
                        'description' => 'Volledige dagbegeleiding zonder BTW',
                        'unit_price' => 650.00,
                        'btw_percentage' => 0,
                    ],
                ];
            } else {
                // Producten voor reguliere organisaties (21%, 9% en 0% BTW verlegd)
                $products = [
                    [
                        'name' => 'Standaard Uurtarief (21% BTW)',
                        'description' => 'Uitvoering werkzaamheden per uur',
                        'unit_price' => 75.00,
                        'btw_percentage' => 21,
                    ],
                    [
                        'name' => 'Montage / Onderaanneming (BTW verlegd 0%)',
                        'description' => 'BTW verlegd naar opdrachtgever (art. 12 lid 5 Wet OB)',
                        'unit_price' => 65.00,
                        'btw_percentage' => 0,
                    ],
                    [
                        'name' => 'Onderhoud & Reparatie Laag Tarief (9% BTW)',
                        'description' => 'Werkzaamheden vallend onder het 9% BTW-tarief',
                        'unit_price' => 55.00,
                        'btw_percentage' => 9,
                    ],
                    [
                        'name' => 'Materiaalkosten (Vrij te prijzen)',
                        'description' => 'Losse materialen en onderdelen',
                        'unit_price' => null,
                        'btw_percentage' => 21,
                    ],
                ];
            }

            foreach ($products as $product) {
                Product::firstOrCreate(
                    ['organisation_id' => $org->id, 'name' => $product['name']],
                    $product
                );
            }
        }
    }
}
