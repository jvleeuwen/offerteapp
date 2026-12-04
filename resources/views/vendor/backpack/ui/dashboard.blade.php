@extends(backpack_view('blank'))

@php
$user = backpack_user();
$isPlatformAdmin = (bool) ($user?->is_platform_admin ?? false);
@endphp

@section('content')
<div class="container-fluid">

    @if($isPlatformAdmin)
    @php
    $organisationsCount = \App\Models\Organisation::count();
    $usersCount = \App\Models\User::count();
    $recentOrganisations = \App\Models\Organisation::latest()->take(6)->get();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Platformbeheer Dashboard</h2>
            <p class="text-muted mb-0">Beheer organisaties en gebruikersaccounts. Priv&eacute;gegevens van organisaties zijn afgeschermd.</p>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0">
            <a href="{{ backpack_url('user/create') }}" class="btn btn-outline-primary">
                <i class="la la-user-plus"></i> Nieuwe gebruiker
            </a>
            <a href="{{ backpack_url('organisation/create') }}" class="btn btn-primary">
                <i class="la la-plus"></i> Nieuwe organisatie
            </a>
        </div>
    </div>

    <div class="row row-cards mb-4">
        <div class="col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Actieve organisaties</div>
                    <div class="h1 mb-1">{{ $organisationsCount }}</div>
                    <a href="{{ backpack_url('organisation') }}" class="small">Bekijk alle organisaties &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Geregistreerde gebruikers</div>
                    <div class="h1 mb-1">{{ $usersCount }}</div>
                    <a href="{{ backpack_url('user') }}" class="small">Bekijk alle gebruikers &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Recent aangemaakte organisaties</h3>
            <a href="{{ backpack_url('organisation') }}" class="btn btn-sm btn-outline-secondary">Alle organisaties</a>
        </div>
        <div class="list-group list-group-flush">
            @forelse($recentOrganisations as $org)
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>{{ $org->name }}</strong>
                    <div class="text-muted small">
                        Prefix: {{ $org->prefix ?? '-' }} &bull; KvK: {{ $org->kvk_number ?? '-' }} &bull; {{ $org->email ?? '-' }}
                    </div>
                </div>
                <a href="{{ backpack_url('organisation/' . $org->id . '/edit') }}" class="btn btn-sm btn-outline-primary">
                    Basisinstellingen
                </a>
            </div>
            @empty
            <div class="list-group-item text-center text-muted py-4">
                Nog geen organisaties aangemaakt. <a href="{{ backpack_url('organisation/create') }}">Maak de eerste organisatie aan &rarr;</a>
            </div>
            @endforelse
        </div>
    </div>
    @else
    @php
    $activeOrg = $user?->organisation;
    $accentColor = $activeOrg?->primary_color ?? '#1e293b';

    $openQuotesCount = \App\Models\Quote::whereIn('status', ['draft', 'sent'])->count();
    $openQuotesValue = \App\Models\Quote::whereIn('status', ['draft', 'sent'])->sum('total');

    $openOrdersCount = \App\Models\Order::where('payment_status', 'open')->count();
    $openOrdersValue = \App\Models\Order::where('payment_status', 'open')->sum('total');

    $paidOrdersRevenue = \App\Models\Order::where('payment_status', 'paid')->sum('total');
    $unconvertedAcceptedRevenue = \App\Models\Quote::where('status', 'accepted')->sum('total');
    $totalRevenue = $paidOrdersRevenue + $unconvertedAcceptedRevenue;

    $paidOrdersThisMonth = \App\Models\Order::where('payment_status', 'paid')
    ->whereYear('order_date', now()->year)
    ->whereMonth('order_date', now()->month)
    ->sum('total');

    $acceptedQuotesThisMonth = \App\Models\Quote::where('status', 'accepted')
    ->whereYear('accepted_at', now()->year)
    ->whereMonth('accepted_at', now()->month)
    ->sum('total');

    $revenueThisMonth = $paidOrdersThisMonth + $acceptedQuotesThisMonth;

    $recentOrders = \App\Models\Order::with('customer')->latest()->take(6)->get();
    $recentQuotes = \App\Models\Quote::with('customer')->latest()->take(6)->get();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Dashboard {{ $activeOrg ? '— ' . $activeOrg->name : '' }}</h2>
            <p class="text-muted mb-0">Overzicht van directe orders, openstaande offertes en totale omzet.</p>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0">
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
                    <div class="text-muted small">Orders betaald: <strong>&euro; {{ number_format($paidOrdersRevenue, 2, ',', '.') }}</strong></div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Omzet deze maand</div>
                    <div class="h1 mb-1">&euro; {{ number_format($revenueThisMonth, 2, ',', '.') }}</div>
                    <div class="text-muted small">{{ now()->translatedFormat('F Y') }}</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Openstaande offertes</div>
                    <div class="h1 mb-1">{{ $openQuotesCount }}</div>
                    <div class="text-muted small">Waarde: <strong>&euro; {{ number_format($openQuotesValue, 2, ',', '.') }}</strong></div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Openstaande orders</div>
                    <div class="h1 mb-1">{{ $openOrdersCount }}</div>
                    <div class="text-muted small">Nog te ontvangen: <strong>&euro; {{ number_format($openOrdersValue, 2, ',', '.') }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Recente orders &amp; directe afrekeningen</h3>
            <a href="{{ backpack_url('order') }}" class="btn btn-sm btn-outline-secondary">Alle orders</a>
        </div>
        <div class="list-group list-group-flush">
            @forelse($recentOrders as $order)
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>{{ $order->order_number }}</strong>
                    <span class="text-muted ms-2">{{ $order->customer?->company_name ?? 'Losse klant op locatie' }}</span>
                    <div class="text-muted small">
                        {{ $order->order_date?->format('d-m-Y') }} &bull; <span class="text-capitalize">{{ $order->payment_method }}</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    @if($order->payment_status === 'paid')
                    <span class="badge bg-success text-white">Betaald</span>
                    @else
                    <span class="badge bg-warning text-dark">Openstaand</span>
                    @endif
                    <strong>&euro; {{ number_format($order->total, 2, ',', '.') }}</strong>
                    <a href="{{ backpack_url('order/' . $order->id . '/edit') }}" class="btn btn-sm btn-outline-primary">Bewerk</a>
                </div>
            </div>
            @empty
            <div class="list-group-item text-center text-muted py-4">
                Nog geen orders geregistreerd. <a href="{{ backpack_url('order/create') }}">Registreer een directe order / Tikkie &rarr;</a>
            </div>
            @endforelse
        </div>
    </div>
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Recent aangemaakte offertes</h3>
            <a href="{{ backpack_url('quote') }}" class="btn btn-sm btn-outline-secondary">Alle offertes</a>
        </div>
        <div class="list-group list-group-flush">
            @forelse($recentQuotes as $quote)
            @php
            $statusBadges = [
            'draft' => ['label' => 'Concept', 'class' => 'bg-secondary text-white'],
            'sent' => ['label' => 'Verzonden', 'class' => 'bg-info text-white'],
            'accepted' => ['label' => 'Geaccepteerd', 'class' => 'bg-success text-white'],
            'converted' => ['label' => 'Omgezet naar order', 'class' => 'bg-primary text-white'],
            'rejected' => ['label' => 'Afgewezen', 'class' => 'bg-danger text-white'],
            ];
            $badge = $statusBadges[$quote->status] ?? ['label' => $quote->status, 'class' => 'bg-secondary text-white'];
            @endphp
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>{{ $quote->quote_number }}</strong>
                    <span class="text-muted ms-2">{{ $quote->customer?->company_name ?? '-' }}</span>
                    <div class="text-muted small">Datum: {{ $quote->quote_date?->format('d-m-Y') }}</div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                    <strong>&euro; {{ number_format($quote->total, 2, ',', '.') }}</strong>
                    <div class="btn-group btn-group-sm">
                        <a href="{{ backpack_url('quote/' . $quote->id . '/pdf') }}" target="_blank" class="btn btn-outline-secondary">PDF</a>
                        @if($quote->public_token)
                        <a href="{{ route('quotes.public.show', $quote->public_token) }}" target="_blank" class="btn btn-outline-secondary">Link</a>
                        @endif
                        <a href="{{ backpack_url('quote/' . $quote->id . '/edit') }}" class="btn btn-outline-primary">Bewerk</a>
                    </div>
                </div>
            </div>
            @empty
            <div class="list-group-item text-center text-muted py-4">
                Nog geen offertes aangemaakt. <a href="{{ backpack_url('quote/create') }}">Maak je eerste offerte &rarr;</a>
            </div>
            @endforelse
        </div>
    </div>
    @endif

</div>
@endsection