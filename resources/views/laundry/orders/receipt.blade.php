<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $sale->number }}</title>
    <style>
        @page { size: {{ $paper }} {{ (int) $paperHeight }}mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000;
            font-family: "Courier New", Courier, monospace;
            font-size: {{ $paper === '58mm' ? '11px' : '12px' }};
            font-weight: 700;
            line-height: 1.35;
        }
        .ticket, .ticket div, .ticket td, .ticket th, .ticket span { color: #000; font-weight: 700; }
        .wrap { width: {{ $paper === '58mm' ? '54mm' : '76mm' }}; margin: 0 auto; padding: 2mm 0 0; }
        .ticket { width: {{ $paper === '58mm' ? '52mm' : '72mm' }}; margin: 0 auto; page-break-inside: avoid; page-break-after: avoid; }
        .center { text-align: center; }
        .shop { font-size: {{ $paper === '58mm' ? '14px' : '16px' }}; text-transform: uppercase; letter-spacing: .3px; }
        .order-no { font-size: {{ $paper === '58mm' ? '14px' : '16px' }}; margin-top: 2px; }
        .rule { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 1px 0; vertical-align: top; }
        .items th { font-size: 11px; border-bottom: 1px dashed #000; padding-bottom: 3px; }
        .name { text-transform: uppercase; word-wrap: break-word; }
        .num { text-align: right; white-space: nowrap; }
        .gap td { padding-top: 5px; }
        .grand td { border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 3px 0; }
        .notes { margin-top: 6px; white-space: pre-wrap; }
        .tools { text-align: center; margin: 0 0 8px; }
        .tools a, .tools button {
            margin: 0 2px 4px;
            background: #111;
            color: #fff;
            border: 0;
            padding: 6px 8px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        @media print {
            .tools { display: none !important; }
            .wrap, .ticket { width: {{ $paper === '58mm' ? '52mm' : '72mm' }}; margin: 0; }
            html, body, .ticket, .ticket div, .ticket td, .ticket th, .ticket span {
                color: #000 !important;
                background: #fff !important;
                font-weight: 700 !important;
            }
        }
    </style>
</head>
<body>
@php
    $money = function ($amount) use ($currencySymbol) {
        return $currencySymbol . ' ' . number_format((float) $amount, 2);
    };
    $customer = $sale->customer;
    $phone = $customer ? ($customer->mobile ?: $customer->phone) : '';
    $shop = $profile['companyName'] ?? ($companyName ?? 'Laundry System');
@endphp

<div class="wrap">
    @if(empty($forPdf))
        <div class="tools">
            <button type="button" onclick="window.print()">Print</button>
            <a href="{{ route('laundry-orders.receipt.pdf', $sale) }}">PDF</a>
            <a href="{{ route('laundry-orders.index') }}">Orders</a>
            <a href="{{ route('laundry-pos.index') }}">New</a>
        </div>
    @endif

    <div class="ticket">
        <div class="center shop">{{ $shop }}</div>
        <div class="center">Laundry receipt</div>
        <div class="center">Receipt No</div>
        <div class="center order-no">{{ $sale->number }}</div>

        <div class="rule"></div>
        <div>Received: {{ optional($sale->sale_date)->format('d M Y H:i') }}</div>
        <div>Collection: {{ optional($sale->due_date)->format('d M Y') ?: '—' }}</div>
        <div>Customer: {{ $customer ? $customer->name : 'Customer' }}{{ $phone ? ' · ' . $phone : '' }}</div>
        <div>Status: {{ \App\Support\LaundryCatalog::statusLabel((string) ($sale->laundry_status ?: 'received')) }}</div>
        <div>Served by: {{ optional($sale->cashier)->name ?: '—' }}</div>
        <div class="rule"></div>

        <table class="items">
            <thead>
                <tr>
                    <th>Service</th>
                    <th class="num">Qty</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                    <tr class="gap">
                        <td class="name" colspan="3">{{ $item->name }}</td>
                    </tr>
                    <tr>
                        <td>Rate {{ $money($item->unit_price) }}</td>
                        <td class="num">{{ $item->measureLabel() }}</td>
                        <td class="num">{{ $money($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table>
            <tr><td>Subtotal</td><td class="num">{{ $money($sale->subtotal) }}</td></tr>
            @if((float) $sale->discount_amount > 0)
                <tr><td>Discount</td><td class="num">{{ $money($sale->discount_amount) }}</td></tr>
            @endif
            <tr class="grand"><td>Grand Total</td><td class="num">{{ $money($sale->total) }}</td></tr>
            <tr><td>Amount Paid</td><td class="num">{{ $money($sale->paid_amount) }}</td></tr>
            <tr><td>Balance Due</td><td class="num">{{ $money($sale->balance) }}</td></tr>
            <tr>
                <td>Payment status</td>
                <td class="num">{{ $sale->paymentStatusLabel() }}</td>
            </tr>
        </table>

        @if($sale->notes)
            <div class="notes">{{ $sale->notes }}</div>
        @endif

        <div class="rule"></div>
        <div class="center">Thank You</div>
        <div class="center">Come Again!</div>
    </div>
</div>
@if(!empty($returnUrl))
<script>
    (function () {
        var left = false;
        function leave() {
            if (left) return;
            left = true;
            window.location.replace(@json($returnUrl));
        }
        window.addEventListener('afterprint', leave);
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 300);
        });
    })();
</script>
@endif
</body>
</html>
