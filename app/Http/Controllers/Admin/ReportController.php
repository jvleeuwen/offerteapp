<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MileageLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Organisation;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = backpack_user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);
        $year = (int) $request->input('year', now()->year);
        $selectedOrgId = $isSuperAdmin ? $request->input('organisation_id') : $user?->organisation_id;

        $organisations = $isSuperAdmin ? Organisation::orderBy('name')->get() : collect();
        $activeOrg = $selectedOrgId ? Organisation::find($selectedOrgId) : $user?->organisation;

        $quarters = [
            1 => ['label' => 'Q1 (Jan - Mrt)', 'months' => [1, 2, 3]],
            2 => ['label' => 'Q2 (Apr - Jun)', 'months' => [4, 5, 6]],
            3 => ['label' => 'Q3 (Jul - Sep)', 'months' => [7, 8, 9]],
            4 => ['label' => 'Q4 (Okt - Dec)', 'months' => [10, 11, 12]],
        ];

        $quarterStats = [];

        foreach ($quarters as $qNum => $qInfo) {
            $orderQuery = Order::query()
                ->where('payment_status', 'paid')
                ->whereYear('order_date', $year)
                ->whereIn(\DB::raw('CAST(strftime("%m", order_date) AS INTEGER)'), $qInfo['months']);

            if ($isSuperAdmin && $selectedOrgId) {
                $orderQuery->where('organisation_id', $selectedOrgId);
            }

            $orderIds = (clone $orderQuery)->pluck('id');
            $items = OrderItem::whereIn('order_id', $orderIds)->get();

            $base21 = $items->where('btw_percentage', 21)->sum(fn ($i) => $i->quantity * $i->unit_price);
            $btw21  = round($base21 * 0.21, 2);

            $base9  = $items->where('btw_percentage', 9)->sum(fn ($i) => $i->quantity * $i->unit_price);
            $btw9   = round($base9 * 0.09, 2);

            $base0  = $items->where('btw_percentage', 0)->sum(fn ($i) => $i->quantity * $i->unit_price);

            $quarterStats[$qNum] = [
                'label'        => $qInfo['label'],
                'orders_count' => $orderIds->count(),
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

        $paymentQuery = Order::query()
            ->where('payment_status', 'paid')
            ->whereYear('order_date', $year);

        if ($isSuperAdmin && $selectedOrgId) {
            $paymentQuery->where('organisation_id', $selectedOrgId);
        }

        $byPaymentMethod = $paymentQuery
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total) as total')
            ->groupBy('payment_method')
            ->get();

        // Kilometerregistratie & zakelijke winstaftrek voor het gekozen jaar
        $mileageQuery = MileageLog::query()->whereYear('trip_date', $year);
        if ($isSuperAdmin && $selectedOrgId) {
            $mileageQuery->where('organisation_id', $selectedOrgId);
        }

        $totalKm = (clone $mileageQuery)->sum('distance_km');
        $totalMileageDeduction = (clone $mileageQuery)->sum('total_deduction');
        $netProfitBeforeTax = round($yearTotals['subtotal'] - $totalMileageDeduction, 2);

        $availableYears = range(now()->year, max(2024, now()->year - 4));

        return view('admin.reports.btw', compact(
            'year',
            'availableYears',
            'isSuperAdmin',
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
        $user = backpack_user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);
        $year = (int) $request->input('year', now()->year);
        $selectedOrgId = $isSuperAdmin ? $request->input('organisation_id') : $user?->organisation_id;

        $query = Order::with(['customer', 'organisation'])
            ->where('payment_status', 'paid')
            ->whereYear('order_date', $year)
            ->orderBy('order_date');

        if ($isSuperAdmin && $selectedOrgId) {
            $query->where('organisation_id', $selectedOrgId);
        }

        $orders = $query->get();
        $filename = "boekhouding-{$year}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Datum', 'Kwartaal', 'Ordernummer', 'Organisatie', 'Klant',
                'Betaalwijze', 'Subtotaal (excl. BTW)', 'BTW Bedrag', 'Totaal (incl. BTW)'
            ], ';');

            foreach ($orders as $order) {
                $quarter = 'Q' . ceil($order->order_date->month / 3);
                fputcsv($file, [
                    $order->order_date->format('d-m-Y'),
                    $quarter,
                    $order->order_number,
                    $order->organisation?->name ?? '',
                    $order->customer?->company_name ?? 'Losse klant op locatie',
                    ucfirst($order->payment_method),
                    number_format($order->subtotal, 2, ',', ''),
                    number_format($order->btw_total, 2, ',', ''),
                    number_format($order->total, 2, ',', ''),
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
