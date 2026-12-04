<?php

namespace App\Services\Accounting;

use App\Enums\PaymentStatus;
use App\Models\MileageLog;
use App\Models\Order;
use Illuminate\Support\Collection;

class VatReportService
{
    /**
     * @return array{
     *     quarterStats: array<int, array<string, mixed>>,
     *     yearTotals: array<string, mixed>,
     *     byPaymentMethod: array<int, object>,
     *     totalKm: float,
     *     totalMileageDeduction: float,
     *     netProfitBeforeTax: float
     * }
     */

    public function buildAnnualReport(int $organisationId, int $year): array
    {
        $quarters = [
            1 => ['label' => 'Q1 (Jan - Mrt)', 'months' => [1, 2, 3]],
            2 => ['label' => 'Q2 (Apr - Jun)', 'months' => [4, 5, 6]],
            3 => ['label' => 'Q3 (Jul - Sep)', 'months' => [7, 8, 9]],
            4 => ['label' => 'Q4 (Okt - Dec)', 'months' => [10, 11, 12]],
        ];

        $paidOrders = Order::with('items')
            ->where('organisation_id', $organisationId)
            ->where('payment_status', PaymentStatus::Paid)
            ->whereYear('order_date', $year)
            ->get();

        $quarterStats = [];

        foreach ($quarters as $qNum => $qInfo) {
            $qOrders = $paidOrders->filter(fn(Order $o) => in_array((int) $o->order_date->month, $qInfo['months'], true));
            $items = $qOrders->flatMap->items;

            $base21 = $items->where('btw_percentage', 21)->sum(fn($i) => $i->quantity * $i->unit_price);
            $btw21  = round($base21 * 0.21, 2);

            $base9  = $items->where('btw_percentage', 9)->sum(fn($i) => $i->quantity * $i->unit_price);
            $btw9   = round($base9 * 0.09, 2);

            $base0  = $items->where('btw_percentage', 0)->sum(fn($i) => $i->quantity * $i->unit_price);

            $quarterStats[$qNum] = [
                'label'        => $qInfo['label'],
                'orders_count' => $qOrders->count(),
                'base_21'      => round($base21, 2),
                'btw_21'       => $btw21,
                'base_9'       => round($base9, 2),
                'btw_9'        => $btw9,
                'base_0'       => round($base0, 2),
                'subtotal'     => round($base21 + $base9 + $base0, 2),
                'btw_total'    => round($btw21 + $btw9, 2),
                'total'        => round($base21 + $btw21 + $base9 + $btw9 + $base0, 2),
            ];
        }

        $yearTotals = [
            'orders_count' => collect($quarterStats)->sum('orders_count'),
            'base_21'      => collect($quarterStats)->sum('base_21'),
            'btw_21'       => collect($quarterStats)->sum('btw_21'),
            'base_9'       => collect($quarterStats)->sum('base_9'),
            'btw_9'        => collect($quarterStats)->sum('btw_9'),
            'base_0'       => collect($quarterStats)->sum('base_0'),
            'subtotal'     => collect($quarterStats)->sum('subtotal'),
            'btw_total'    => collect($quarterStats)->sum('btw_total'),
            'total'        => collect($quarterStats)->sum('total'),
        ];

        $byPaymentMethod = $paidOrders
            ->groupBy(fn(Order $o) => $o->payment_method->value)
            ->map(function (Collection $group, string $method) {
                return (object) [
                    'payment_method' => $method,
                    'count'          => $group->count(),
                    'total'          => $group->sum('total'),
                ];
            })
            ->values()
            ->all();


        $mileageQuery = MileageLog::query()
            ->where('organisation_id', $organisationId)
            ->whereYear('trip_date', $year);

        $totalKm = (float) (clone $mileageQuery)->sum('distance_km');
        $totalMileageDeduction = (float) (clone $mileageQuery)->sum('total_deduction');
        $netProfitBeforeTax = round((float) $yearTotals['subtotal'] - $totalMileageDeduction, 2);

        return compact(
            'quarterStats',
            'yearTotals',
            'byPaymentMethod',
            'totalKm',
            'totalMileageDeduction',
            'netProfitBeforeTax'
        );
    }

    /**
     * @return Collection<int, Order>
     */
    public function getPaidOrdersForYear(int $organisationId, int $year): Collection
    {
        return Order::with(['customer', 'organisation'])
            ->where('organisation_id', $organisationId)
            ->where('payment_status', PaymentStatus::Paid)
            ->whereYear('order_date', $year)
            ->orderBy('order_date')
            ->get();
    }
}
