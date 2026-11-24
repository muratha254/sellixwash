<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Transaction Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #222; }
        h2 { margin: 0 0 4px; }
        .muted { color: #666; font-size: 11px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; }
        th { background: #a56b32; color: #fff; text-align: left; }
        .num { text-align: center; }
    </style>
</head>
<body>
    <h2>Transaction Report</h2>
    <div class="muted">{{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d-M-Y') }} to {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d-M-Y') }}</div>
    <div class="muted">Total Received {{ $received }} &nbsp; Total Sent {{ $sent }} &nbsp; Balance {{ $received - $sent }}</div>
    <table>
        <thead>
            <tr>
                <th>Tran #</th>
                <th>Date</th>
                <th>CC Code</th>
                <th>Customer</th>
                <th>Item</th>
                <th class="num">Received</th>
                <th class="num">Sent</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>#{{ $row['id'] }}</td>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['code'] }}</td>
                    <td>{{ $row['customer'] }}</td>
                    <td>{{ $row['item'] }}</td>
                    <td class="num">{{ $row['received'] }}</td>
                    <td class="num">{{ $row['sent'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No transactions found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
