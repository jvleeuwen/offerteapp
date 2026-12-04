@php
    $customersMap = \App\Models\Customer::all()->mapWithKeys(fn($c) => [
        $c->id => trim(implode(', ', array_filter([$c->address, trim($c->postal_code . ' ' . $c->city)])))
    ]);
    $orgsMap = \App\Models\Organisation::all()->mapWithKeys(fn($o) => [
        $o->id => ['address' => $o->full_address, 'rate' => (float) ($o->mileage_rate ?? 0.23)]
    ]);
@endphp
<div id="mileage-maps" data-customers='@json($customersMap)' data-orgs='@json($orgsMap)' style="display:none;"></div>

@include('crud::fields.inc.wrapper_start')
<div class="alert alert-light border d-flex justify-content-between align-items-center mb-0">
    <div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="recalc-distance-btn">
            <i class="la la-route"></i> Herbereken afstand op basis van adressen
        </button>
        <small class="text-muted ms-2" id="distance-status">Wordt ook automatisch herberekend zodra je een adres aanpast.</small>
    </div>
    <div class="fs-5">
        Aftrekbaar bedrag: <strong id="mileage-deduction-preview">€ 0,00</strong>
    </div>
</div>
@include('crud::fields.inc.wrapper_end')

@push('after_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fromInput = document.querySelector('input[name="from_address"]');
    const toInput = document.querySelector('input[name="to_address"]');
    const roundTripInput = document.querySelector('input[name="is_round_trip"][type="checkbox"]');
    const kmInput = document.querySelector('input[name="distance_km"]');
    const rateInput = document.querySelector('input[name="rate_per_km"]');
    const previewEl = document.getElementById('mileage-deduction-preview');
    const statusEl = document.getElementById('distance-status');
    const btn = document.getElementById('recalc-distance-btn');

    const mapsEl = document.getElementById('mileage-maps');
    const customersMap = JSON.parse(mapsEl.dataset.customers);
    const orgsMap = JSON.parse(mapsEl.dataset.orgs);
    const customerSelect = document.querySelector('select[name="customer_id"]');
    const orgSelect = document.querySelector('select[name="organisation_id"]');

    if (customerSelect) {
        customerSelect.addEventListener('change', function () {
            if (customersMap[this.value] && toInput) {
                toInput.value = customersMap[this.value];
                fetchDistance();
            }
        });
    }

    if (orgSelect) {
        orgSelect.addEventListener('change', function () {
            const org = orgsMap[this.value];
            if (org) {
                if (fromInput && !window.location.pathname.endsWith('/edit')) fromInput.value = org.address;
                if (rateInput && !window.location.pathname.endsWith('/edit')) rateInput.value = org.rate;
                fetchDistance();
            }
        });
    }

    function updateDeductionPreview() {
        const km = parseFloat(kmInput?.value) || 0;
        const rate = parseFloat(rateInput?.value) || 0.23;
        const total = km * rate;
        if (previewEl) {
            previewEl.textContent = '€ ' + total.toLocaleString('nl-NL', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }

    async function fetchDistance() {
        const from = fromInput?.value?.trim();
        const to = toInput?.value?.trim();
        const isRoundTrip = roundTripInput ? roundTripInput.checked : true;

        if (!from || !to) return;

        statusEl.textContent = 'Afstand berekenen...';
        try {
            const res = await fetch('{{ backpack_url("mileage-log/calculate-distance") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ from_address: from, to_address: to, is_round_trip: isRoundTrip })
            });
            const data = await res.json();
            if (data.distance_km !== null) {
                kmInput.value = data.distance_km;
                statusEl.textContent = 'Afstand bijgewerkt (' + (isRoundTrip ? 'heen & terug' : 'enkele reis') + ').';
                updateDeductionPreview();
            } else {
                statusEl.textContent = 'Adres niet gevonden — vul kilometers handmatig in.';
            }
        } catch (e) {
            statusEl.textContent = 'Kon afstand niet ophalen — vul handmatig in.';
        }
    }

    if (fromInput) fromInput.addEventListener('change', fetchDistance);
    if (toInput) toInput.addEventListener('change', fetchDistance);
    if (roundTripInput) roundTripInput.addEventListener('change', fetchDistance);
    if (btn) btn.addEventListener('click', fetchDistance);

    if (kmInput) kmInput.addEventListener('input', updateDeductionPreview);
    if (rateInput) rateInput.addEventListener('input', updateDeductionPreview);

    updateDeductionPreview();
});
</script>
@endpush
