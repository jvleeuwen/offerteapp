<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MileageLog;
use App\Models\Order;
use App\Models\Organisation;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if (!$user || $user->isPlatformAdmin() || !$user->organisation_id) {
            abort(403, 'Platformbeheerders hebben geen toegang tot privé-boekhoudgegevens van organisaties.');
        }

        $isPlatformAdmin = false;
        $year = (int) $request->input('year', now()->year);
        $selectedOrgId = $user->organisation_id;

        $organisations = collect();
        $activeOrg = Organisation::find($selectedOrgId);

        $quarters = [
            1 => ['label' => 'Q1 (Jan - Mrt)', 'months' => [1, 2, 3]],
            2 => ['label' => 'Q2 (Apr - Jun)', 'months' => [4, 5, 6]],
            3 => ['label' => 'Q3 (Jul - Sep)', 'months' => [7, 8, 9]],
            4 => ['label' => 'Q4 (Okt - Dec)', 'months' => [10, 11, 12]],
        ];

        $paidOrders = Order::with('items')
            ->where('organisation_id', $selectedOrgId)
            ->where('payment_status', 'paid')
            ->whereYear('order_date', $year)
            ->get();

        $quarterStats = [];

        foreach ($quarters as $qNum => $qInfo) {
            $qOrders = $paidOrders->filter(fn ($o) => in_array((int) $o->order_date->month, $qInfo['months'], true));
            $items = $qOrders->flatMap->items;

            $base21 = $items->where('btw_percentage', 21)->sum(fn ($i) => $i->quantity * $i->unit_price);
            $btw21  = round($base21 * 0.21, 2);

            $base9  = $items->where('btw_percentage', 9)->sum(fn ($i) => $i->quantity * $i->unit_price);
            $btw9   = round($base9 * 0.09, 2);

            $base0  = $items->where('btw_percentage', 0)->sum(fn ($i) => $i->quantity * $i->unit_price);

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
            ->groupBy('payment_method')
            ->map(function ($group, $method) {
                return (object) [
                    'payment_method' => $method,
                    'count'          => $group->count(),
                    'total'          => $group->sum('total'),
                ];
            })
            ->values();

        $mileageQuery = MileageLog::query()
            ->where('organisation_id', $selectedOrgId)
            ->whereYear('trip_date', $year);

        $totalKm = (clone $mileageQuery)->sum('distance_km');
        $totalMileageDeduction = (clone $mileageQuery)->sum('total_deduction');
        $netProfitBeforeTax = round($yearTotals['subtotal'] - $totalMileageDeduction, 2);

        $availableYears = range(now()->year, max(2024, now()->year - 4));

        return view('admin.reports.btw', compact(
            'year',
            'availableYears',
            'isPlatformAdmin',
            'organisations',
            'selectedOrgId',
            'activeOrg',
            'quarterStats',
            'yearTotals',
            'byPaymentMethod',
            'totalKm',
            'totalMileageDeduction',
            'netProfitBeforeTax'
        ));
    }

    public function exportCsv(Request $request)
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if (!$user || $user->isPlatformAdmin() || !$user->organisation_id) {
            abort(403, 'Platformbeheerders hebben geen toegang tot privé-boekhoudgegevens van organisaties.');
        }

        $year = (int) $request->input('year', now()->year);
        $selectedOrgId = $user->organisation_id;

        $orders = Order::with(['customer', 'organisation'])
            ->where('organisation_id', $selectedOrgId)
            ->where('payment_status', 'paid')
            ->whereYear('order_date', $year)
            ->orderBy('order_date')
            ->get();

        $filename = "boekhouding-{$year}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Datum',
                'Kwartaal',
                'Ordernummer',
                'Organisatie',
                'Klant',
                'Betaalwijze',
                'Subtotaal (excl. BTW)',
                'BTW Bedrag',
                'Totaal (incl. BTW)'
            ], ';');

            foreach ($orders as $order) {
                $quarter = 'Q' . ceil($order->order_date->month / 3);
                fputcsv($file, [
                    $order->order_date->format('d-m-Y'),
                    $quarter,
                    $order->order_number,
                    $order->organisation ? $order->organisation->name : '',
                    $order->customer ? $order->customer->company_name : 'Losse klant op locatie',
                    ucfirst($order->payment_method),
                    number_format((float) $order->subtotal, 2, ',', ''),
                    number_format((float) $order->btw_total, 2, ',', ''),
                    number_format((float) $order->total, 2, ',', ''),
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
