<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Service Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Service Report</h1>
    <p>{{ $filters['from'] }} to {{ $filters['to'] }}</p>
    <p>
        KG {{ rtrim(rtrim(number_format($kilograms, 3), '0'), '.') }}
        · Items {{ rtrim(rtrim(number_format($pieces, 3), '0'), '.') }}
        · Total {{ $currencySymbol }} {{ number_format($revenue, 2) }}
        · Outstanding {{ $currencySymbol }} {{ number_format($outstandingTotal, 2) }}
    </p>
    <table>
        <thead><tr><th>Category</th><th class="num">Revenue</th></tr></thead>
        <tbody>
            @foreach($sectionTotals as $row)
                <tr><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['revenue'], 2) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <table>
        <thead><tr><th>Service</th><th>Category</th><th class="num">KG</th><th class="num">Items</th><th class="num">Revenue</th></tr></thead>
        <tbody>
            @foreach($services as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['section'] }}</td>
                    <td class="num">{{ number_format($row['kg'], 3) }}</td>
                    <td class="num">{{ number_format($row['pieces'], 3) }}</td>
                    <td class="num">{{ number_format($row['revenue'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        @if($services->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="2"><strong>Total amount</strong></td>
                    <td class="num"><strong>{{ number_format($kilograms, 3) }}</strong></td>
                    <td class="num"><strong>{{ number_format($pieces, 3) }}</strong></td>
                    <td class="num"><strong>{{ number_format($revenue, 2) }}</strong></td>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
