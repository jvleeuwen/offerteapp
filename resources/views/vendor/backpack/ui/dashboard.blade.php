@extends(backpack_view('blank'))

@php
    $user = backpack_user();
    $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);
    $selectedOrgId = $isSuperAdmin ? request('organisation_id') : $user?->organisation_id;

    // Basisqueries (Global Scope filtert automatisch voor gewone gebruikers)
    $quoteQuery = \App\Models\Quote::query();
    $customerQuery = \App\Models\Customer::query();

    // Als super-admin een specifieke organisatie kiest in het dashboard-filter
    if ($isSuperAdmin && $selectedOrgId) {
        $quoteQuery->where('organisation_id', $selectedOrgId);
        $customerQuery->where('organisation_id', $selectedOrgId);
    }

    // KPI-berekeningen
    $openQuotesCount = (clone $quoteQuery)->whereIn('status', ['draft', 'sent'])->count();
    $openQuotesValue = (clone $quoteQuery)->whereIn('status', ['draft', 'sent'])->sum('total');

    $acceptedQuotesCount = (clone $quoteQuery)->where('status', 'accepted')->count();
    $acceptedRevenue = (clone $quoteQuery)->where('status', 'accepted')->sum('total');

    $acceptedThisMonth = (clone $quoteQuery)
        ->where('status', 'accepted')
        ->whereYear('accepted_at', now()->year)
        ->whereMonth('accepted_at', now()->month)
        ->sum('total');

    $customersCount = $customerQuery->count();

    // Recente offertes
    $recentQuotes = (clone $quoteQuery)
        ->with(['customer', 'organisation'])
        ->latest()
        ->take(8)
        ->get();

    $organisations = $isSuperAdmin ? \App\Models\Organisation::orderBy('name')->get() : collect();
    $activeOrg = $selectedOrgId ? \App\Models\Organisation::find($selectedOrgId) : $user?->organisation;
    $accentColor = $activeOrg?->primary_color ?? '#1e293b';
@endphp

@section('content')
<div class="container-fluid">

    <!-- Header & Organisatie-filter voor Super Admin -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">
                Dashboard {{ $activeOrg ? '— ' . $activeOrg->name : '(Alle organisaties)' }}
            </h2>
            <p class="text-muted mb-0">Overzicht van offertes, openstaande posten en geaccepteerde omzet.</p>
        </div>

        <div class="d-flex gap-2 mt-2 mt-md-0">
            @if($isSuperAdmin)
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

            <a href="{{ backpack_url('quote/create') }}" class="btn btn-primary" style="background-color: {{ $accentColor }}; border-color: {{ $accentColor }};">
                <i class="la la-plus"></i> Nieuwe offerte
            </a>
        </div>
    </div>

    <!-- KPI Kaarten -->
    <div class="row row-cards mb-4">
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
                    <div class="subheader">Geaccepteerde omzet (totaal)</div>
                    <div class="h1 mb-1 text-success">&euro; {{ number_format($acceptedRevenue, 2, ',', '.') }}</div>
                    <div class="text-muted small">
                        Uit <strong>{{ $acceptedQuotesCount }}</strong> geaccepteerde offerte(s)
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Geaccepteerd deze maand</div>
                    <div class="h1 mb-1">&euro; {{ number_format($acceptedThisMonth, 2, ',', '.') }}</div>
                    <div class="text-muted small">
                        {{ now()->translatedFormat('F Y') }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="subheader">Totaal klanten</div>
                    <div class="h1 mb-1">{{ $customersCount }}</div>
                    <div class="text-muted small">
                        <a href="{{ backpack_url('customer') }}">Bekijk klanten &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recente Offertes Tabel -->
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
                        @if($isSuperAdmin && !$selectedOrgId)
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
                            @if($isSuperAdmin && !$selectedOrgId)
                                <td>{{ $quote->organisation?->name ?? '-' }}</td>
                            @endif
                            <td>{{ $quote->customer?->company_name ?? '-' }}</td>
                            <td>{{ $quote->quote_date?->format('d-m-Y') }}</td>
                            <td>
                                @php
                                    $statusBadges = [
                                        'draft' => ['label' => 'Concept', 'class' => 'bg-secondary text-white'],
                                        'sent' => ['label' => 'Verzonden', 'class' => 'bg-info text-white'],
                                        'accepted' => ['label' => 'Geaccepteerd', 'class' => 'bg-success text-white'],
                                        'rejected' => ['label' => 'Afgewezen', 'class' => 'bg-danger text-white'],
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
