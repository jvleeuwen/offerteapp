<?php

namespace Database\Seeders;

use App\Models\MileageLog;
use App\Models\Order;
use App\Models\Organisation;
use Illuminate\Database\Seeder;

class MileageLogSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Organisation::all() as $org) {
            $order = Order::where('organisation_id', $org->id)->first();

            if (! $order) {
                continue;
            }

            $rate = $org->mileage_rate ?? 0.230;
            $distance = 42.00; // retour Veenendaal - Ede

            MileageLog::firstOrCreate(
                [
                    'organisation_id' => $org->id,
                    'order_id' => $order->id,
                    'to_address' => 'Transportweg 4, Veenendaal',
                ],
                [
                    'customer_id' => $order->customer_id,
                    'trip_date' => now()->subDays(2),
                    'from_address' => $org->address . ', ' . $org->city,
                    'is_round_trip' => true,
                    'distance_km' => $distance,
                    'rate_per_km' => $rate,
                    'total_deduction' => round($distance * $rate, 2),
                    'notes' => 'Klantbezoek en oplevering op locatie',
                ]
            );
        }
    }
}
