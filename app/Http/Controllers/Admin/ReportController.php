<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Services\Accounting\VatReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, VatReportService $reportService)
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

        $report = $reportService->buildAnnualReport($selectedOrgId, $year);
        $availableYears = range(now()->year, max(2024, now()->year - 4));

        return view('admin.reports.btw', array_merge($report, compact(
            'year',
            'availableYears',
            'isPlatformAdmin',
            'organisations',
            'selectedOrgId',
            'activeOrg'
        )));
    }

    public function exportCsv(Request $request, VatReportService $reportService)
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if (!$user || $user->isPlatformAdmin() || !$user->organisation_id) {
            abort(403, 'Platformbeheerders hebben geen toegang tot privé-boekhoudgegevens van organisaties.');
        }

        $year = (int) $request->input('year', now()->year);
        $orders = $reportService->getPaidOrdersForYear($user->organisation_id, $year);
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
                    $order->payment_method->label(),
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
