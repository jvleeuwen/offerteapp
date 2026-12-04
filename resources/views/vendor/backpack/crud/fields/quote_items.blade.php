@php
$quote = $crud->getCurrentEntry();
$items = old('items', $quote ? $quote->items->toArray() : [['product_id' => '', 'description' => '', 'quantity' => 1, 'unit_price' => '0.00', 'btw_percentage' => 21]]);
$products = \App\Models\Product::all();
$isPlatformAdmin = backpack_user()?->is_platform_admin ?? false;

$orgsData = \App\Models\Organisation::all()->mapWithKeys(fn($org) => [
    $org->id => [
        'prefix'      => \App\Models\Quote::generateQuoteNumber($org->id),
        'orderPrefix' => \App\Models\Order::generateOrderNumber($org->id),
        'btwExempt'   => (bool) $org->btw_exempt,
    ]
]);



$initialOrgId = $quote?->organisation_id ?? backpack_user()?->organisation_id ?? \App\Models\Organisation::first()?->id;
$initialBtwExempt = $initialOrgId && isset($orgsData[$initialOrgId]) ? $orgsData[$initialOrgId]['btwExempt'] : false;

$jsConfig = [
'rowIndex' => count($items),
'isPlatformAdmin' => $isPlatformAdmin,
'orgsData' => $orgsData,
'initialBtwExempt' => $initialBtwExempt,
];
@endphp

@include('crud::fields.inc.wrapper_start')
<label>{!! $field['label'] !!}</label>

<table class="table table-bordered table-sm" id="quote-items-table">
    <thead>
        <tr>
            <th style="width: 22%">Product (optioneel)</th>
            <th>Omschrijving</th>
            <th style="width: 10%">Aantal</th>
            <th style="width: 14%">Prijs</th>
            <th style="width: 11%" class="btw-col">BTW %</th>
            <th style="width: 13%" class="text-end">Regeltotaal</th>
            <th style="width: 5%"></th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $index => $item)
        <tr>
            <td>
                <select name="items[{{ $index }}][product_id]" class="form-control product-select">
                    <option value="">-- Vrije regel --</option>
                    @foreach($products as $product)
                    <option value="{{ $product->id }}"
                        data-name="{{ $product->name }}"
                        data-price="{{ $product->unit_price ?? '' }}"
                        data-btw="{{ $product->btw_percentage }}"
                        {{ ($item['product_id'] ?? '') == $product->id ? 'selected' : '' }}>
                        {{ $product->name }}
                        @if($product->unit_price !== null)
                        (€{{ number_format($product->unit_price, 2, ',', '.') }})
                        @else
                        (Prijs invullen)
                        @endif
                    </option>
                    @endforeach
                </select>
            </td>
            <td><input type="text" name="items[{{ $index }}][description]" class="form-control item-desc" value="{{ $item['description'] ?? '' }}" required></td>
            <td><input type="number" step="0.01" name="items[{{ $index }}][quantity]" class="form-control item-qty" value="{{ $item['quantity'] ?? 1 }}" required></td>
            <td><input type="number" step="0.01" name="items[{{ $index }}][unit_price]" class="form-control item-price" value="{{ $item['unit_price'] ?? '0.00' }}" required></td>
            <td class="btw-col">
                <select name="items[{{ $index }}][btw_percentage]" class="form-control item-btw">
                    <option value="21" {{ ($item['btw_percentage'] ?? 21) == 21 ? 'selected' : '' }}>21%</option>
                    <option value="9" {{ ($item['btw_percentage'] ?? 21) == 9 ? 'selected' : '' }}>9%</option>
                    <option value="0" {{ ($item['btw_percentage'] ?? 21) == 0 ? 'selected' : '' }}>0%</option>
                </select>
            </td>
            <td class="text-end align-middle fw-semibold item-line-total">€ 0,00</td>
            <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-danger remove-row">&times;</button></td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="d-flex justify-content-between align-items-start mt-2">
    <button type="button" class="btn btn-sm btn-secondary" id="add-quote-item">+ Regel toevoegen</button>

    <div class="card p-3" style="min-width: 280px;">
        <div id="btw-summary-rows">
            <div class="d-flex justify-content-between mb-1">
                <span>Subtotaal (excl. BTW):</span>
                <strong id="quote-subtotal">€ 0,00</strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span>BTW totaal:</span>
                <strong id="quote-btw">€ 0,00</strong>
            </div>
            <hr class="my-1">
        </div>
        <div class="d-flex justify-content-between mt-1 fs-5">
            <strong id="quote-total-label">Totaal (incl. BTW):</strong>
            <strong id="quote-total">€ 0,00</strong>
        </div>
        <small id="btw-exempt-note" class="text-muted mt-1" style="display:none;">Vrijgesteld van BTW</small>
    </div>
</div>

<div id="quote-items-config" data-config='@json($jsConfig)' style="display:none;"></div>
@include('crud::fields.inc.wrapper_end')
@push('after_scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const configEl = document.getElementById('quote-items-config');
        const config = JSON.parse(configEl.dataset.config);
        let rowIndex = config.rowIndex;
        let isBtwExempt = config.initialBtwExempt;
        const tableBody = document.querySelector('#quote-items-table tbody');

        function formatEuro(amount) {
            return '€ ' + amount.toLocaleString('nl-NL', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function applyBtwVisibility() {
            document.querySelectorAll('.btw-col').forEach(el => {
                el.style.display = isBtwExempt ? 'none' : '';
            });

            const btwSummary = document.getElementById('btw-summary-rows');
            const totalLabel = document.getElementById('quote-total-label');
            const exemptNote = document.getElementById('btw-exempt-note');

            if (btwSummary) btwSummary.style.display = isBtwExempt ? 'none' : '';
            if (totalLabel) totalLabel.textContent = isBtwExempt ? 'Totaal:' : 'Totaal (incl. BTW):';
            if (exemptNote) exemptNote.style.display = isBtwExempt ? 'block' : 'none';

            if (isBtwExempt) {
                tableBody.querySelectorAll('.item-btw').forEach(sel => sel.value = '0');
            }
        }

        function recalculateTotals() {
            let subtotal = 0;
            let btwTotal = 0;

            tableBody.querySelectorAll('tr').forEach(row => {
                const qty = parseFloat(row.querySelector('.item-qty')?.value) || 0;
                const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
                const btwPct = isBtwExempt ? 0 : (parseFloat(row.querySelector('.item-btw')?.value) || 0);

                const lineExcl = qty * price;
                const lineBtw = lineExcl * (btwPct / 100);

                subtotal += lineExcl;
                btwTotal += lineBtw;

                const lineTotalEl = row.querySelector('.item-line-total');
                if (lineTotalEl) {
                    lineTotalEl.textContent = formatEuro(lineExcl);
                }
            });

            document.getElementById('quote-subtotal').textContent = formatEuro(subtotal);
            document.getElementById('quote-btw').textContent = formatEuro(btwTotal);
            document.getElementById('quote-total').textContent = formatEuro(subtotal + btwTotal);
        }

        document.getElementById('add-quote-item').addEventListener('click', function() {
            const firstRow = tableBody.querySelector('tr');
            const newRow = firstRow.cloneNode(true);
            newRow.querySelectorAll('input, select').forEach(el => {
                el.name = el.name.replace(/\[\d+\]/, `[${rowIndex}]`);
                if (el.tagName === 'INPUT') {
                    el.value = el.classList.contains('item-qty') ? '1' : '';
                } else if (el.classList.contains('product-select')) {
                    el.selectedIndex = 0;
                } else if (el.classList.contains('item-btw')) {
                    el.value = isBtwExempt ? '0' : '21';
                }
            });
            newRow.querySelector('.item-line-total').textContent = formatEuro(0);
            tableBody.appendChild(newRow);
            rowIndex++;
            applyBtwVisibility();
            recalculateTotals();
        });

        tableBody.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-row') && tableBody.querySelectorAll('tr').length > 1) {
                e.target.closest('tr').remove();
                recalculateTotals();
            }
        });

        tableBody.addEventListener('input', function(e) {
            if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-price')) {
                recalculateTotals();
            }
        });

        tableBody.addEventListener('change', function(e) {
            if (e.target.classList.contains('product-select')) {
                const option = e.target.selectedOptions[0];
                const row = e.target.closest('tr');
                const priceInput = row.querySelector('.item-price');

                if (option.value) {
                    row.querySelector('.item-desc').value = option.dataset.name;
                    row.querySelector('.item-btw').value = isBtwExempt ? '0' : option.dataset.btw;

                    if (option.dataset.price !== '') {
                        priceInput.value = option.dataset.price;
                    } else {
                        priceInput.value = '';
                        priceInput.focus();
                    }
                }
            }
            recalculateTotals();
        });

    if (config.isPlatformAdmin) {
        const orgSelect = document.querySelector('select[name="organisation_id"]');
        const quoteInput = document.querySelector('input[name="quote_number"]');
        const orderInput = document.querySelector('input[name="order_number"]');

        function handleOrgChange() {
            const orgInfo = orgSelect ? config.orgsData[orgSelect.value] : null;
            if (orgInfo) {
                if (!window.location.pathname.endsWith('/edit')) {
                    if (quoteInput) quoteInput.value = orgInfo.prefix;
                    if (orderInput) orderInput.value = orgInfo.orderPrefix;
                }
                isBtwExempt = orgInfo.btwExempt;
                if (!isBtwExempt) {
                    tableBody.querySelectorAll('.item-btw').forEach(sel => {
                        if (sel.value === '0') sel.value = '21';
                    });
                }
                applyBtwVisibility();
                recalculateTotals();
            }
        }

        if (orgSelect) {
            orgSelect.addEventListener('change', handleOrgChange);
            handleOrgChange();
        }
    }


    applyBtwVisibility();
    recalculateTotals();
});
</script>
@endpush