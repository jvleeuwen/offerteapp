@php
    $entry = $crud->getCurrentEntry();
    $order = ($entry instanceof \App\Models\Order) ? $entry : null;
    $mileage = $order?->mileageLog;

    $userOrg = $order?->organisation ?? backpack_user()?->organisation;
    $initialCustomerAddress = $order?->customer ? $order->customer->full_address : '';

    $hasMileage = old('mileage_enabled', $mileage ? 1 : ($userOrg?->auto_calculate_mileage ? 1 : 0));
    $fromAddress = old('mileage_from_address', $mileage?->from_address ?? ($userOrg?->full_address ?? ''));
    $toAddress = old('mileage_to_address', $mileage?->to_address ?: $initialCustomerAddress);
    $isRoundTrip = old('mileage_round_trip', $mileage ? (int) $mileage->is_round_trip : 1);
    $distanceKm = old('mileage_distance_km', $mileage?->distance_km ?? '');
    $ratePerKm = old('mileage_rate_per_km', $mileage?->rate_per_km ?? ($userOrg?->mileage_rate ?? 0.23));

    $customersMap = \App\Models\Customer::all()->mapWithKeys(fn($c) => [
        $c->id => $c->full_address,
    ]);

    $jsMileageConfig = [
        'customers' => $customersMap,
        'calcUrl'   => backpack_url('mileage-log/calculate-distance'),
        'csrf'      => csrf_token(),
    ];
@endphp

@include('crud::fields.inc.wrapper_start')
<div class="card border-secondary mt-2">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <div class="form-check mb-0">
            <input type="hidden" name="mileage_enabled" value="0">
            <input class="form-check-input" type="checkbox" name="mileage_enabled" id="mileage_enabled" value="1" {{ $hasMileage ? 'checked' : '' }}>
            <label class="form-check-label fw-bold" for="mileage_enabled">
                Kilometerregistratie bij deze order (intern — komt niet op factuur/offerte)
            </label>
        </div>
        <span class="badge bg-secondary text-white">Winstaftrek: <span id="order-mileage-deduction">&euro; 0,00</span></span>
    </div>

    <div class="card-body" id="order-mileage-fields" style="{{ $hasMileage ? '' : 'display:none;' }}">
        <div class="row">
            <div class="col-md-5 mb-2">
                <label class="form-label small">Van adres (aanpasbaar)</label>
                <input type="text" name="mileage_from_address" id="mileage_from_address" class="form-control form-control-sm" value="{{ $fromAddress }}">
            </div>
            <div class="col-md-5 mb-2">
                <label class="form-label small">Naar adres (klantadres of handmatig)</label>
                <input type="text" name="mileage_to_address" id="mileage_to_address" class="form-control form-control-sm" value="{{ $toAddress }}">
            </div>
            <div class="col-md-2 mb-2 d-flex align-items-end">
                <div class="form-check mb-1">
                    <input type="hidden" name="mileage_round_trip" value="0">
                    <input class="form-check-input" type="checkbox" name="mileage_round_trip" id="mileage_round_trip" value="1" {{ $isRoundTrip ? 'checked' : '' }}>
                    <label class="form-check-label small" for="mileage_round_trip">Heen &amp; terug</label>
                </div>
            </div>
        </div>

        <div class="row align-items-end mt-1">
            <div class="col-md-3">
                <label class="form-label small">Afstand (km totaal)</label>
                <input type="number" step="0.01" name="mileage_distance_km" id="mileage_distance_km" class="form-control form-control-sm" value="{{ $distanceKm }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Vergoeding per km (&euro;)</label>
                <input type="number" step="0.001" name="mileage_rate_per_km" id="mileage_rate_per_km" class="form-control form-control-sm" value="{{ $ratePerKm }}">
            </div>
            <div class="col-md-6 d-flex align-items-center justify-content-between mt-2 mt-md-0">
                <button type="button" class="btn btn-sm btn-outline-primary" id="order-recalc-km-btn">
                    <i class="la la-route"></i> Herbereken afstand
                </button>
                <small class="text-muted ms-2" id="order-mileage-status"></small>
            </div>
        </div>
    </div>
</div>
<div id="order-mileage-config" data-config='@json($jsMileageConfig)' style="display:none;"></div>
@include('crud::fields.inc.wrapper_end')

@push('after_scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const cfg = JSON.parse(document.getElementById('order-mileage-config').dataset.config);
        const enabledCb = document.getElementById('mileage_enabled');
        const fieldsBox = document.getElementById('order-mileage-fields');
        const fromInput = document.getElementById('mileage_from_address');
        const toInput = document.getElementById('mileage_to_address');
        const roundCb = document.getElementById('mileage_round_trip');
        const kmInput = document.getElementById('mileage_distance_km');
        const rateInput = document.getElementById('mileage_rate_per_km');
        const deductionEl = document.getElementById('order-mileage-deduction');
        const statusEl = document.getElementById('order-mileage-status');
        const recalcBtn = document.getElementById('order-recalc-km-btn');
        const customerSelect = document.querySelector('select[name="customer_id"]');

        function updatePreview() {
            const km = parseFloat(kmInput?.value) || 0;
            const rate = parseFloat(rateInput?.value) || 0.23;
            const total = enabledCb.checked ? (km * rate) : 0;
            deductionEl.textContent = '\u20AC ' + total.toLocaleString('nl-NL', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        async function calculateOrderDistance() {
            if (!enabledCb.checked) return;
            const from = fromInput.value.trim();
            const to = toInput.value.trim();
            if (!from || !to) return;

            statusEl.textContent = 'Afstand berekenen...';
            try {
                const res = await fetch(cfg.calcUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrf
                    },
                    body: JSON.stringify({
                        from_address: from,
                        to_address: to,
                        is_round_trip: roundCb.checked
                    })
                });
                const data = await res.json();
                if (data.distance_km !== null) {
                    kmInput.value = data.distance_km;
                    statusEl.textContent = 'Herberekend (' + (roundCb.checked ? 'heen & terug' : 'enkele reis') + ')';
                    updatePreview();
                } else {
                    statusEl.textContent = 'Adres niet gevonden — vul km handmatig in';
                }
            } catch (e) {
                statusEl.textContent = 'Kon afstand niet ophalen';
            }
        }

        function handleCustomerChange() {
            const customerId = customerSelect?.value;
            const addr = customerId ? cfg.customers[customerId] : '';
            if (addr && toInput) {
                toInput.value = addr;
                calculateOrderDistance();
            }
        }

        if (customerSelect) {
            customerSelect.addEventListener('change', handleCustomerChange);
            if (window.jQuery) {
                window.jQuery(customerSelect).on('change', handleCustomerChange);
            }
            if (customerSelect.value && !toInput.value) {
                handleCustomerChange();
            }
        }

        if (enabledCb.checked && fromInput.value.trim() && toInput.value.trim() && !kmInput.value) {
            calculateOrderDistance();
        }

        enabledCb.addEventListener('change', function() {
            fieldsBox.style.display = this.checked ? '' : 'none';
            if (this.checked && !kmInput.value) calculateOrderDistance();
            updatePreview();
        });

        fromInput.addEventListener('change', calculateOrderDistance);
        toInput.addEventListener('change', calculateOrderDistance);
        roundCb.addEventListener('change', calculateOrderDistance);
        recalcBtn.addEventListener('click', calculateOrderDistance);
        kmInput.addEventListener('input', updatePreview);
        rateInput.addEventListener('input', updatePreview);

        updatePreview();
    });
</script>
@endpush
