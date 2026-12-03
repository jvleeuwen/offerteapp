<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Offerte {{ $quote->quote_number }}</title>
    @php
        $org = $quote->organisation;
        $customer = $quote->customer;
        $primary = $org->primary_color ?? '#1e293b';
        $secondary = $org->secondary_color ?? '#3b82f6';
        $isBtwExempt = (bool) ($org->btw_exempt ?? false);

        // Laad logo als base64 zodat DomPDF het altijd 100% betrouwbaar rendert
                $logoBase64 = null;
        if ($org && $org->logo) {
            $cleanPath = ltrim(preg_replace('#^/?storage/#', '', $org->logo), '/');
            $possiblePaths = [
                \Illuminate\Support\Facades\Storage::disk('public')->path($cleanPath),
                \Illuminate\Support\Facades\Storage::disk('local')->path($cleanPath),
                public_path('storage/' . $cleanPath),
                storage_path('app/' . $cleanPath),
            ];

            foreach ($possiblePaths as $path) {
                if (file_exists($path) && is_file($path)) {
                    $type = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                    $mime = match ($type) {
                        'svg' => 'image/svg+xml',
                        'jpg', 'jpeg' => 'image/jpeg',
                        'png' => 'image/png',
                        'gif' => 'image/gif',
                        'webp' => 'image/webp',
                        default => 'image/png',
                    };
                    $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
                    break;
                }
            }
        }
    @endphp
    <style>
        @page { margin: 35px 40px 70px 40px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #334155;
            line-height: 1.5;
        }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .logo { max-height: 75px; max-width: 220px; }
        .org-details { text-align: right; font-size: 10px; color: #475569; }
        .org-name { font-size: 15px; font-weight: bold; color: {{ $primary }}; margin-bottom: 4px; }
        .divider { border-top: 2px solid {{ $secondary }}; margin: 20px 0; }
        .meta-table td { vertical-align: top; width: 50%; }
        .doc-title { font-size: 22px; font-weight: bold; color: {{ $primary }}; margin: 0 0 10px 0; }
        .meta-info td { padding: 2px 0; font-size: 10.5px; }
        .meta-label { color: #64748b; width: 115px; }
        .items-table { margin-top: 25px; }
        .items-table th {
            background-color: {{ $primary }};
            color: #ffffff;
            text-align: left;
            padding: 8px 10px;
            font-size: 10px;
            text-transform: uppercase;
        }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .text-right { text-align: right; }
        .totals-wrapper { margin-top: 20px; width: 100%; }
        .totals-table { width: 270px; float: right; }
        .totals-table td { padding: 5px 8px; }
        .totals-grand td {
            border-top: 2px solid {{ $secondary }};
            font-weight: bold;
            font-size: 13px;
            color: {{ $primary }};
            padding-top: 8px;
        }
        .notes-box {
            clear: both;
            margin-top: 35px;
            padding: 12px 15px;
            background-color: #f8fafc;
            border-left: 3px solid {{ $secondary }};
            font-size: 10.5px;
        }
        .signature-box {
            margin-top: 40px;
            width: 100%;
        }
        .signature-box td { width: 50%; vertical-align: top; padding-top: 30px; }
        .sig-line { border-top: 1px solid #94a3b8; width: 80%; padding-top: 5px; font-size: 10px; color: #64748b; }
        .footer {
            position: fixed;
            bottom: -45px;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            font-size: 9px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            <td>
                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" class="logo" alt="{{ $org->name }}">
                @else
                    <div class="org-name" style="font-size: 20px;">{{ $org->name }}</div>
                @endif
            </td>
            <td class="org-details">
                <div class="org-name">{{ $org->name }}</div>
                @if($org->address) {{ $org->address }}<br> @endif
                @if($org->postal_code || $org->city) {{ $org->postal_code }} {{ $org->city }}<br> @endif
                @if($org->phone) Tel: {{ $org->phone }}<br> @endif
                @if($org->email) {{ $org->email }}<br> @endif
                @if($org->kvk_number) KvK: {{ $org->kvk_number }}<br> @endif
                @if(!$isBtwExempt && $org->btw_number) BTW: {{ $org->btw_number }} @endif
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table class="meta-table">
        <tr>
            <td>
                <strong>Offerte voor:</strong><br>
                {{ $customer->company_name }}<br>
                @if($customer->contact_name) T.a.v. {{ $customer->contact_name }}<br> @endif
                @if($customer->address) {{ $customer->address }}<br> @endif
                @if($customer->postal_code || $customer->city) {{ $customer->postal_code }} {{ $customer->city }}<br> @endif
                @if($customer->btw_number) BTW-nr: {{ $customer->btw_number }} @endif
            </td>
            <td>
                <div class="doc-title">OFFERTE</div>
                <table class="meta-info">
                    <tr>
                        <td class="meta-label">Offertenummer:</td>
                        <td><strong>{{ $quote->quote_number }}</strong></td>
                    </tr>
                    <tr>
                        <td class="meta-label">Offertedatum:</td>
                        <td>{{ \Carbon\Carbon::parse($quote->quote_date)->format('d-m-Y') }}</td>
                    </tr>
                    @if($quote->valid_until)
                    <tr>
                        <td class="meta-label">Geldig tot:</td>
                        <td>{{ \Carbon\Carbon::parse($quote->valid_until)->format('d-m-Y') }}</td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Omschrijving</th>
                <th class="text-right" style="width: 12%;">Aantal</th>
                <th class="text-right" style="width: 18%;">Prijs</th>
                @if(!$isBtwExempt)
                    <th class="text-right" style="width: 12%;">BTW</th>
                @endif
                <th class="text-right" style="width: 18%;">Totaal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quote->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td class="text-right">{{ number_format($item->quantity, 2, ',', '.') }}</td>
                <td class="text-right">&euro; {{ number_format($item->unit_price, 2, ',', '.') }}</td>
                @if(!$isBtwExempt)
                    <td class="text-right">{{ $item->btw_percentage }}%</td>
                @endif
                <td class="text-right">&euro; {{ number_format($item->line_total, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-wrapper">
        <table class="totals-table">
            @if(!$isBtwExempt)
                <tr>
                    <td>Subtotaal (excl. BTW):</td>
                    <td class="text-right">&euro; {{ number_format($quote->subtotal, 2, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>BTW totaal:</td>
                    <td class="text-right">&euro; {{ number_format($quote->btw_total, 2, ',', '.') }}</td>
                </tr>
                <tr class="totals-grand">
                    <td>Totaal (incl. BTW):</td>
                    <td class="text-right">&euro; {{ number_format($quote->total, 2, ',', '.') }}</td>
                </tr>
            @else
                <tr class="totals-grand">
                    <td>Totaalbedrag:</td>
                    <td class="text-right">&euro; {{ number_format($quote->total, 2, ',', '.') }}</td>
                </tr>
                <tr>
                    <td colspan="2" class="text-right" style="font-size: 9.5px; color: #64748b;">
                        Vrijgesteld van BTW
                    </td>
                </tr>
            @endif
        </table>
    </div>

    @if($quote->notes)
    <div class="notes-box">
        <strong>Opmerkingen:</strong><br>
        {!! nl2br(e($quote->notes)) !!}
    </div>
    @endif

    <table class="signature-box">
        <tr>
            <td><div class="sig-line">Datum &amp; handtekening voor akkoord ({{ $customer->company_name }})</div></td>
            <td><div class="sig-line">Naam ondertekenaar</div></td>
        </tr>
    </table>

    <div class="footer">
        @if($org->quote_footer)
            {{ $org->quote_footer }}<br>
        @endif
        {{ $org->name }} @if($org->kvk_number) &bull; KvK: {{ $org->kvk_number }} @endif @if(!$isBtwExempt && $org->btw_number) &bull; BTW: {{ $org->btw_number }} @endif @if($org->email) &bull; {{ $org->email }} @endif
    </div>

</body>
</html>
