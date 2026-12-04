@extends(backpack_view('blank'))

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Boekhouding &amp; BTW-overzicht ({{ $year }})</h2>
            <p class="text-muted mb-0">
                Overzicht op basis van betaalde orders {{ $activeOrg ? 'voor ' . $activeOrg->name : '(Alle organisaties)' }}.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0">
            <form method="GET" action="{{ backpack_url('reports/btw') }}" class="d-flex gap-2">
                @if($isSuperAdmin)
                    <select name="organisation_id" onchange="this.form.submit()" class="form-select">
                        <option value="">Alle organisaties</option>
                        @foreach($organisations as $org)
                            <option value="{{ $org->id }}" {{ $selectedOrgId == $org->id ? 'selected' : '' }}>
                                {{ $org->name }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select name="year" onchange="this.form.submit()" class="form-select">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>

            <a href="{{ backpack_url('reports/btw/export?year=' . $year . ($selectedOrgId ? '&organisation_id=' . $selectedOrgId : '')) }}"
               class="btn btn-outline-success">
                <i class="la la-file-csv"></i> Export CSV (Excel)
            </a>
        </div>
    </div>

    @if($activeOrg?->btw_exempt)
        <div class="alert alert-info mb-4">
            <strong>Let op:</strong> {{ $activeOrg->name }} staat ingesteld als <strong>vrijgesteld van BTW (KOR)</strong>. Alle omzet valt onder het 0%-tarief (Rubriek 1e).
        </div>
    @elseif($activeOrg && $yearTotals['base_0'] > 0)
        <div class="alert alert-warning mb-4 d-flex justify-content-between align-items-center">
            <div>
                <strong>BTW verlegd (Rubriek 1e):</strong> Voor {{ $activeOrg->name }} is in {{ $year }} voor
                <strong>&euro; {{ number_format($yearTotals['base_0'], 2, ',', '.') }}</strong> aan omzet gefactureerd met <strong>BTW verlegd (0%)</strong>.
            </div>
            <span class="badge bg-warning text-dark">Rubriek 1e</span>
        </div>
    @endif

    <!-- Kwartaal & BTW-aangifte tabel -->
    <div class="card mb-4">
        <div class="card-header">
            <h3 class="card-title mb-0">Kwartaaloverzicht voor BTW-aangifte (Rubriek 1a, 1b &amp; 1e)</h3>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th class="text-end">Orders</th>
                        <th class="text-end">Omzet 21%<br><small class="text-muted">(Rubriek 1a)</small></th>
                        <th class="text-end">BTW 21%</th>
                        <th class="text-end">Omzet 9%<br><small class="text-muted">(Rubriek 1b)</small></th>
                        <th class="text-end">BTW 9%</th>
                        <th class="text-end">
                            @if($activeOrg?->btw_exempt)
                                Vrijgesteld (KOR)<br><small class="text-muted">(Rubriek 1e)</small>
                            @elseif($activeOrg)
                                BTW verlegd (0%)<br><small class="text-muted">(Rubriek 1e)</small>
                            @else
                                BTW verlegd / Vrij<br><small class="text-muted">(Rubriek 1e)</small>
                            @endif
                        </th>
                        <th class="text-end">Totaal excl. BTW</th>
                        <th class="text-end">Af te dragen BTW</th>
                        <th class="text-end">Totaal incl. BTW</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($quarterStats as $q)
                        <tr>
                            <td><strong>{{ $q['label'] }}</strong></td>
                            <td class="text-end">{{ $q['orders_count'] }}</td>
                            <td class="text-end">&euro; {{ number_format($q['base_21'], 2, ',', '.') }}</td>
                            <td class="text-end text-muted">&euro; {{ number_format($q['btw_21'], 2, ',', '.') }}</td>
                            <td class="text-end">&euro; {{ number_format($q['base_9'], 2, ',', '.') }}</td>
                            <td class="text-end text-muted">&euro; {{ number_format($q['btw_9'], 2, ',', '.') }}</td>
                            <td class="text-end fw-semibold {{ !$activeOrg?->btw_exempt && $q['base_0'] > 0 ? 'text-warning' : '' }}">
                                &euro; {{ number_format($q['base_0'], 2, ',', '.') }}
                            </td>
                            <td class="text-end fw-semibold">&euro; {{ number_format($q['subtotal'], 2, ',', '.') }}</td>
                            <td class="text-end fw-semibold text-danger">&euro; {{ number_format($q['btw_total'], 2, ',', '.') }}</td>
                            <td class="text-end fw-bold">&euro; {{ number_format($q['total'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td>Jaartotaal {{ $year }}</td>
                        <td class="text-end">{{ $yearTotals['orders_count'] }}</td>
                        <td class="text-end">&euro; {{ number_format($yearTotals['base_21'], 2, ',', '.') }}</td>
                        <td class="text-end">&euro; {{ number_format($yearTotals['btw_21'], 2, ',', '.') }}</td>
                        <td class="text-end">&euro; {{ number_format($yearTotals['base_9'], 2, ',', '.') }}</td>
                        <td class="text-end">&euro; {{ number_format($yearTotals['btw_9'], 2, ',', '.') }}</td>
                        <td class="text-end {{ !$activeOrg?->btw_exempt && $yearTotals['base_0'] > 0 ? 'text-warning' : '' }}">
                            &euro; {{ number_format($yearTotals['base_0'], 2, ',', '.') }}
                        </td>
                        <td class="text-end">&euro; {{ number_format($yearTotals['subtotal'], 2, ',', '.') }}</td>
                        <td class="text-end text-danger">&euro; {{ number_format($yearTotals['btw_total'], 2, ',', '.') }}</td>
                        <td class="text-end text-success">&euro; {{ number_format($yearTotals['total'], 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Uitsplitsing per betaalmethode -->
    <div class="card mb-4">
        <div class="card-header">
            <h3 class="card-title mb-0">Omzet per betaalmethode ({{ $year }})</h3>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Betaalwijze</th>
                        <th class="text-end">Aantal betalingen</th>
                        <th class="text-end">Totaal ontvangen (incl. BTW)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($byPaymentMethod as $pm)
                        <tr>
                            <td class="text-capitalize"><strong>{{ $pm->payment_method }}</strong></td>
                            <td class="text-end">{{ $pm->count }}</td>
                            <td class="text-end fw-semibold">&euro; {{ number_format($pm->total, 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">Nog geen betaalde orders in {{ $year }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Kilometeraftrek & Winstberekening -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0">Zakelijke kilometeraftrek &amp; resultaat ({{ $year }})</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="text-muted small">Omzet excl. BTW ({{ $year }})</div>
                    <div class="h2 mb-0">&euro; {{ number_format($yearTotals['subtotal'], 2, ',', '.') }}</div>
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="text-muted small">Zakelijke kilometeraftrek ({{ number_format($totalKm, 2, ',', '.') }} km)</div>
                    <div class="h2 mb-0 text-primary">- &euro; {{ number_format($totalMileageDeduction, 2, ',', '.') }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Resultaat na kilometeraftrek (v&oacute;&oacute;r inkomstenbelasting)</div>
                    <div class="h2 mb-0 text-success">&euro; {{ number_format($netProfitBeforeTax, 2, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
