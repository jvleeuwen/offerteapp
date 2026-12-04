<?php

namespace App\Services;

use App\Models\MileageLog;
use App\Models\Order;

class OrderMileageService
{
    /**
     * @param array<string, mixed> $input
     */
    public function syncFromRequest(Order $order, array $input): void
    {
        $enabled = filter_var($input['mileage_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (!$enabled) {
            $order->mileageLog()->delete();
            return;
        }

        $fromAddress = (string) ($input['mileage_from_address'] ?? '');
        $toAddress = (string) ($input['mileage_to_address'] ?? '');
        $isRoundTrip = filter_var($input['mileage_round_trip'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $km = $input['mileage_distance_km'] ?? null;
        $defaultRate = $order->organisation ? $order->organisation->mileage_rate : 0.23;
        $rate = (float) ($input['mileage_rate_per_km'] ?? $defaultRate);

        if (($km === null || $km === '') && $fromAddress && $toAddress) {
            $km = DistanceCalculator::calculateKm($fromAddress, $toAddress, $isRoundTrip) ?? 0;
        }

        MileageLog::updateOrCreate(
            ['order_id' => $order->id],
            [
                'organisation_id' => $order->organisation_id,
                'customer_id'     => $order->customer_id,
                'trip_date'       => $order->order_date->toDateString(),
                'from_address'    => $fromAddress,
                'to_address'      => $toAddress,
                'is_round_trip'   => $isRoundTrip,
                'distance_km'     => (float) ($km ?? 0),
                'rate_per_km'     => $rate,
                'notes'           => 'Rit bij order ' . $order->order_number,
            ]
        );
    }
}
