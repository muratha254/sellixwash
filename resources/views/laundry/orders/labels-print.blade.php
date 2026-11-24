<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Print Labels</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 16px; background: #fff; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
        @page { size: A4; margin: 8mm; }
    </style>
</head>
<body>
    <p class="no-print">
        <button type="button" onclick="window.print()">Print</button>
        <button type="button" onclick="window.close()">Close</button>
    </p>
    @include('laundry.orders.partials.label-stickers')
    @if(!empty($autoPrint))
    <script>window.addEventListener('load', function () { window.print(); });</script>
    @endif
</body>
</html>
