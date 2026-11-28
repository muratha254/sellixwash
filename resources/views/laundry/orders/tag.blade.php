<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Tags {{ $sale->number }}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 16px; color: #111; }
        .toolbar { margin-bottom: 14px; }
        .toolbar p { margin: 6px 0 0; color: #444; font-size: 13px; }
        .toolbar button { height: 34px; padding: 0 14px; border: 0; border-radius: 4px; background: #1565C0; color: #fff; font-weight: 700; cursor: pointer; }
        .sheet { display: flex; flex-wrap: wrap; gap: 6mm; }
        .tag { width: 72mm; min-height: 40mm; box-sizing: border-box; border: 1px dashed #111; border-radius: 3mm; padding: 3.5mm 4mm; page-break-inside: avoid; }
        .name { display: block; font-size: 16px; font-weight: 700; line-height: 1.2; }
        .phone { margin: 2px 0 0; font-size: 15px; font-weight: 700; }
        .pay { display: inline-block; margin: 4px 0 0; padding: 1px 6px; border: 1px solid #111; border-radius: 999px; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .clothes, .meta { margin: 3px 0 0; font-size: 11px; }
        @page { size: A4; margin: 8mm; }
        @media print {
            .toolbar { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print tags</button>
        <p>One sticker per piece. Stick it on the item, then read the name, phone, and payment status when the customer collects.</p>
    </div>
    <div class="sheet">
        @foreach($stickers as $sticker)
            <article class="tag">
                <strong class="name">{{ $customerName }}</strong>
                <p class="phone">{{ $phone !== '' ? $phone : 'No phone' }}</p>
                <span class="pay">{{ $paymentLabel }}</span>
                @if($clothesName !== '')
                    <p class="clothes">Clothes: {{ $clothesName }}</p>
                @endif
                <p class="meta">{{ $sale->number }} · {{ $sticker['item'] }}@if($sticker['piece'] !== '') · {{ $sticker['piece'] }}@endif</p>
            </article>
        @endforeach
    </div>
</body>
</html>
