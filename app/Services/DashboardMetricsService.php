<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\Quote;
use App\Models\User;

class DashboardMetricsService
{
    /**
     * @return array<string, mixed>
     */
    public function getForUser(?User $user): array
    {
        $isPlatformAdmin = (bool) ($user?->isPlatformAdmin() ?? false);

        if ($isPlatformAdmin) {
            return [
                'isPlatformAdmin'     => true,
                'organisationsCount'  => Organisation::count(),
                'usersCount'          => User::count(),
                'recentOrganisations' => Organisation::latest()->take(6)->get(),
            ];
        }

        $activeOrg = $user?->organisation;
        $accentColor = $activeOrg ? $activeOrg->primary_color : '#1e293b';

        $openQuotesCount = Quote::whereIn('status', [QuoteStatus::Draft, QuoteStatus::Sent])->count();
        $openQuotesValue = (float) Quote::whereIn('status', [QuoteStatus::Draft, QuoteStatus::Sent])->sum('total');

        $openOrdersCount = Order::where('payment_status', PaymentStatus::Open)->count();
        $openOrdersValue = (float) Order::where('payment_status', PaymentStatus::Open)->sum('total');

        $paidOrdersRevenue = (float) Order::where('payment_status', PaymentStatus::Paid)->sum('total');
        $unconvertedAcceptedRevenue = (float) Quote::where('status', QuoteStatus::Accepted)->sum('total');
        $totalRevenue = $paidOrdersRevenue + $unconvertedAcceptedRevenue;

        $paidOrdersThisMonth = (float) Order::where('payment_status', PaymentStatus::Paid)
            ->whereYear('order_date', now()->year)
            ->whereMonth('order_date', now()->month)
            ->sum('total');

        $acceptedQuotesThisMonth = (float) Quote::where('status', QuoteStatus::Accepted)
            ->whereYear('accepted_at', now()->year)
            ->whereMonth('accepted_at', now()->month)
            ->sum('total');

        return [
            'isPlatformAdmin'    => false,
            'activeOrg'          => $activeOrg,
            'accentColor'        => $accentColor,
            'openQuotesCount'    => $openQuotesCount,
            'openQuotesValue'    => $openQuotesValue,
            'openOrdersCount'    => $openOrdersCount,
            'openOrdersValue'    => $openOrdersValue,
            'paidOrdersRevenue'  => $paidOrdersRevenue,
            'totalRevenue'       => $totalRevenue,
            'revenueThisMonth'   => $paidOrdersThisMonth + $acceptedQuotesThisMonth,
            'recentOrders'       => Order::with('customer')->latest()->take(6)->get(),
            'recentQuotes'       => Quote::with('customer')->latest()->take(6)->get(),
        ];
    }
}
