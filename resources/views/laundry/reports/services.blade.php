@extends('layouts.fleet')

@section('title', 'Service Report')

@section('content')
<style>
    .sr h1 { margin: 0; font-size: 22px; }
    .sr form { display: flex; gap: 8px; align-items: end; margin: 12px 0; flex-wrap: wrap; }
    .sr label { display: block; font-size: 12px; color: #6b7686; }
    .sr input, .sr select { border: 1px solid #e3e8ef; border-radius: 8px; padding: 6px 8px; }
    .sr-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 8px; margin-bottom: 14px; }
    .sr-cards div { background: #fff; border: 1px solid #e6ebf2; border-radius: 10px; padding: 10px; }
    .sr-cards strong { display: block; font-size: 18px; }
    .sr table { width: 100%; background: #fff; border-collapse: collapse; margin-bottom: 16px; }
    .sr th { background: #8a5a2b; color: #fff; text-align: left; padding: 8px; }
    .sr td { padding: 8px; border-bottom: 1px solid #f0f2f6; }
    .num { text-align: right; }
</style>
<div class="sr">
    <h1>Service Report</h1>
    <form method="get">
        <div><label>From</label><input type="date" name="from" value="{{ $filters['from'] }}"></div>
        <div><label>To</label><input type="date" name="to" value="{{ $filters['to'] }}"></div>
        <div>
            <label>Category</label>
            <select name="section">
                <option value="">All</option>
                @foreach($sections as $key => $label)
                    <option value="{{ $key }}" {{ $filters['section'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit">Filter</button>
        <a href="{{ route('reports.services') }}">Clear</a>
        <button type="submit" formaction="{{ route('reports.services.pdf') }}">Print PDF</button>
    </form>
    <div class="sr-cards">
        @foreach($sectionTotals as $row)
            <div>{{ $row['label'] }}<strong>{{ $currencySymbol }} {{ number_format($row['revenue'], 2) }}</strong></div>
        @endforeach
        <div>Total KG<strong>{{ rtrim(rtrim(number_format($kilograms, 3), '0'), '.') }}</strong></div>
        <div>Individual items<strong>{{ rtrim(rtrim(number_format($pieces, 3), '0'), '.') }}</strong></div>
        <div>Outstanding<strong>{{ $currencySymbol }} {{ number_format($outstandingTotal, 2) }}</strong></div>
    </div>
    <table>
        <thead>
            <tr><th>Service</th><th>Category</th><th>Pricing</th><th class="num">KG</th><th class="num">Items</th><th class="num">Revenue</th></tr>
        </thead>
        <tbody>
            @forelse($services as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['section'] }}</td>
                    <td>{{ $row['method'] }}</td>
                    <td class="num">{{ $row['kg'] > 0 ? rtrim(rtrim(number_format($row['kg'], 3), '0'), '.') : '—' }}</td>
                    <td class="num">{{ $row['pieces'] > 0 ? rtrim(rtrim(number_format($row['pieces'], 3), '0'), '.') : '—' }}</td>
                    <td class="num">{{ $currencySymbol }} {{ number_format($row['revenue'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No laundry orders in this range.</td></tr>
            @endforelse
        </tbody>
    </table>
    <h2 style="font-size:16px;">Outstanding balances</h2>
    <table>
        <thead><tr><th>Order</th><th>Customer</th><th class="num">Balance</th></tr></thead>
        <tbody>
            @forelse($outstanding as $order)
                <tr>
                    <td>{{ $order->number }}</td>
                    <td>{{ optional($order->customer)->name }}</td>
                    <td class="num">{{ $currencySymbol }} {{ number_format((float) $order->balance, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No balances due in this range.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
