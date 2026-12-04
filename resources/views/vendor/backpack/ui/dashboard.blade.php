@extends(backpack_view('blank'))

@php
    $user = backpack_user();
    $isPlatformAdmin = (bool) ($user?->is_platform_admin ?? false);
    $selectedOrgId = $isPlatformAdmin ? request('organisation_id') : $user?->organisation_id;

    $quoteQuery = \App\Models\Quote::query();
    $orderQuery = \App\Models\Order::query();

    if ($isPlatformAdmin && $selectedOrgId) {
        $quoteQuery->where('organisation_id', $selectedOrgId);
        $orderQuery->where('organisation_id', $selectedOrgId);
    }

    $openQuotesCount = (clone $quoteQuery)->whereIn('status', ['draft', 'sent'])->count();
    $openQuotesValue = (clone $quoteQuery)->whereIn('status', ['draft', 'sent'])->sum('total');

    $openOrdersCount = (clone $orderQuery)->where('payment_status', 'open')->count();
    $openOrdersValue = (clone $orderQuery)->where('payment_status', 'open')->sum('total');

    $paidOrdersRevenue = (clone $orderQuery)->where('payment_status', 'paid')->sum('total');
    $unconvertedAcceptedRevenue = (clone $quoteQuery)->where('status', 'accepted')->sum('total');
    $totalRevenue = $paidOrdersRevenue + $unconvertedAcceptedRevenue;

    $paidOrdersThisMonth = (clone $orderQuery)
        ->where('payment_status', 'paid')
        ->whereYear('order_date', now()->year)
        ->whereMonth('order_date', now()->month)
        ->sum('total');

    $acceptedQuotesThisMonth = (clone $quoteQuery)
        ->where('status', 'accepted')
        ->whereYear('accepted_at', now()->year)
        ->whereMonth('accepted_at', now()->month)
        ->sum('total');

    $revenueThisMonth = $paidOrdersThisMonth + $acceptedQuotesThisMonth;

    $recentOrders = (clone $orderQuery)
        ->with(['customer', 'organisation'])
        ->latest()
        ->take(6)
        ->get();

    $recentQuotes = (clone $quoteQuery)
        ->with(['customer', 'organisation'])
        ->latest()
        ->take(6)
        ->get();

    $organisations = $isPlatformAdmin ? \App\Models\Organisation::orderBy('name')->get() : collect();
    $activeOrg = $selectedOrgId ? \App\Models\Organisation::find($selectedOrgId) : $user?->organisation;
    $accentColor = $activeOrg?->primary_color ?? '#1e293b';
@endphp

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">
                Dashboard {{ $activeOrg ? '— ' . $activeOrg->name : '(Alle organisaties)' }}
            </h2>
            <p class="text-muted mb-0">Overzicht van directe orders, openstaande offertes en totale omzet.</p>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0">
            @if($isPlatformAdmin)
                <form method="GET" action="{{ backpack_url('dashboard') }}" class="d-flex align-items-center">
                    <select name="organisation_id" onchange="this.form.submit()" class="form-select">
                        <option value="">Alle organisaties</option>
                        @foreach($organisations as $org)
                            <option value="{{ $org->id }}" {{ $selectedOrgId == $org->id ? 'selected' : '' }}>
                                {{ $org->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            <a href="{{ backpack_url('order/create') }}" class="btn btn-outline-primary">
                <i class="la la-plus"></i> Nieuwe order / Tikkie
            </a>

            <a href="{{ backpack_url('quote/create') }}" class="btn btn-primary" style="background-color: {{ $accentColor }}; border-color: {{ $accentColor }};">
                <i class="la la-plus"></i> Nieuwe offerte
            </a>
        </div>
    </div>

    <div class="row row-cards mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Totale omzet</div>
                    <div class="h1 mb-1 text-success">&euro; {{ number_format($totalRevenue, 2, ',', '.') }}</div>
                    <div class="text-muted small">
                        Orders betaald: <strong>&euro; {{ number_format($paidOrdersRevenue, 2, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Omzet deze maand</div>
                    <div class="h1 mb-1">&euro; {{ number_format($revenueThisMonth, 2, ',', '.') }}</div>
                    <div class="text-muted small">
                        {{ now()->translatedFormat('F Y') }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Openstaande offertes</div>
                    <div class="h1 mb-1">{{ $openQuotesCount }}</div>
                    <div class="text-muted small">
                        Waarde: <strong>&euro; {{ number_format($openQuotesValue, 2, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Openstaande orders</div>
                    <div class="h1 mb-1">{{ $openOrdersCount }}</div>
                    <div class="text-muted small">
                        Nog te ontvangen: <strong>&euro; {{ number_format($openOrdersValue, 2, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Recente orders &amp; directe afrekeningen</h3>
            <a href="{{ backpack_url('order') }}" class="btn btn-sm btn-outline-secondary">Alle orders</a>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Ordernummer</th>
                        @if($isPlatformAdmin && !$selectedOrgId)
                            <th>Organisatie</th>
                        @endif
                        <th>Klant</th>
                        <th>Datum</th>
                        <th>Betaalwijze</th>
                        <th>Status</th>
                        <th class="text-end">Totaal</th>
                        <th class="text-end">Acties</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentOrders as $order)
                        <tr>
                            <td><strong>{{ $order->order_number }}</strong></td>
                            @if($isPlatformAdmin && !$selectedOrgId)
                                <td>{{ $order->organisation?->name ?? '-' }}</td>
                            @endif
                            <td>{{ $order->customer?->company_name ?? 'Losse klant op locatie' }}</td>
                            <td>{{ $order->order_date?->format('d-m-Y') }}</td>
                            <td class="text-capitalize">{{ $order->payment_method }}</td>
                            <td>
                                @if($order->payment_status === 'paid')
                                    <span class="badge bg-success text-white">Betaald</span>
                                @else
                                    <span class="badge bg-warning text-dark">Openstaand</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">&euro; {{ number_format($order->total, 2, ',', '.') }}</td>
                            <td class="text-end">
                                <a href="{{ backpack_url('order/' . $order->id . '/edit') }}" class="btn btn-sm btn-outline-primary">
                                    Bewerk
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Nog geen orders geregistreerd. <a href="{{ backpack_url('order/create') }}">Registreer een directe order / Tikkie &rarr;</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Recent aangemaakte offertes</h3>
            <a href="{{ backpack_url('quote') }}" class="btn btn-sm btn-outline-secondary">Alle offertes</a>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Offertenummer</th>
                        @if($isPlatformAdmin && !$selectedOrgId)
                            <th>Organisatie</th>
                        @endif
                        <th>Klant</th>
                        <th>Datum</th>
                        <th>Status</th>
                        <th class="text-end">Totaal</th>
                        <th class="text-end">Acties</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentQuotes as $quote)
                        <tr>
                            <td><strong>{{ $quote->quote_number }}</strong></td>
                            @if($isPlatformAdmin && !$selectedOrgId)
                                <td>{{ $quote->organisation?->name ?? '-' }}</td>
                            @endif
                            <td>{{ $quote->customer?->company_name ?? '-' }}</td>
                            <td>{{ $quote->quote_date?->format('d-m-Y') }}</td>
                            <td>
                                @php
                                    $statusBadges = [
                                        'draft'     => ['label' => 'Concept', 'class' => 'bg-secondary text-white'],
                                        'sent'      => ['label' => 'Verzonden', 'class' => 'bg-info text-white'],
                                        'accepted'  => ['label' => 'Geaccepteerd', 'class' => 'bg-success text-white'],
                                        'converted' => ['label' => 'Omgezet naar order', 'class' => 'bg-primary text-white'],
                                        'rejected'  => ['label' => 'Afgewezen', 'class' => 'bg-danger text-white'],
                                    ];
                                    $badge = $statusBadges[$quote->status] ?? ['label' => $quote->status, 'class' => 'bg-secondary text-white'];
                                @endphp
                                <span class="badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                            </td>
                            <td class="text-end fw-semibold">&euro; {{ number_format($quote->total, 2, ',', '.') }}</td>
                            <td class="text-end">
                                <a href="{{ backpack_url('quote/' . $quote->id . '/pdf') }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    PDF
                                </a>
                                @if($quote->public_token)
                                    <a href="{{ route('quotes.public.show', $quote->public_token) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        Link
                                    </a>
                                @endif
                                <a href="{{ backpack_url('quote/' . $quote->id . '/edit') }}" class="btn btn-sm btn-outline-primary">
                                    Bewerk
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Nog geen offertes aangemaakt. <a href="{{ backpack_url('quote/create') }}">Maak je eerste offerte &rarr;</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
