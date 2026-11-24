<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Daily Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #222; }
        h2 { margin: 0 0 4px; }
        .muted { color: #666; font-size: 11px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; }
        th { background: #a56b32; color: #fff; text-align: left; }
        .num { text-align: center; }
    </style>
</head>
<body>
    <h2>Daily Report</h2>
    <div class="muted">{{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d-M-Y') }} to {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d-M-Y') }}</div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Item</th>
                <th class="num">Received</th>
                <th class="num">Sent</th>
                <th class="num">Due (Pending)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['item'] }}</td>
                    <td class="num">{{ $row['received'] }}</td>
                    <td class="num">{{ $row['sent'] }}</td>
                    <td class="num">{{ $row['due'] }}</td>
                    <td>{{ $row['status'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No items in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
