@extends('layouts.fleet')

@section('title', 'Service Report')

@section('content')
@include('layouts.partials.page-header', [
    'title' => 'Service Report',
    'subtitle' => 'Revenue by service for the selected dates',
    'backUrl' => route('dashboard'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Service Report'],
    ],
])

<style>
    .sr-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; padding: 12px 15px; background: #fafbfc; border-bottom: 1px solid #eef0f3; }
    .sr-field { display: flex; flex-direction: column; min-width: 150px; }
    .sr-field label { margin: 0 0 4px; color: #6b7280; font-size: 12px; font-weight: 600; }
    .sr-field .form-control { height: 36px; }
    .sr-actions { display: flex; gap: 8px; align-items: center; }
    .sr-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .sr-cards div { background: #fff; border: 1px solid #e5e7eb; border-top: 3px solid #1565C0; border-radius: 8px; padding: 12px 14px; color: #64748b; font-size: 13px; font-weight: 700; }
    .sr-cards strong { display: block; margin-top: 4px; color: #243038; font-size: 20px; }
    .sr-cards .sr-total, .sr-cards .sr-kg { border-top-color: #00BCD4; }
    .sr-cards .sr-due { border-top-color: #dd4b39; }
    .sr-total-row td { font-weight: 800; background: #E0F7FA; }
    .sr-num { text-align: right; }
    .sr-gap { margin-top: 14px; }
</style>

<div class="sx-box sx-items-card">
    <form method="get" class="sr-filters">
        <div class="sr-field">
            <label for="sr-from">From</label>
            <input id="sr-from" type="date" name="from" value="{{ $filters['from'] }}" class="form-control">
        </div>
        <div class="sr-field">
            <label for="sr-to">To</label>
            <input id="sr-to" type="date" name="to" value="{{ $filters['to'] }}" class="form-control">
        </div>
        <div class="sr-field">
            <label for="sr-section">Category</label>
            <select id="sr-section" name="section" class="form-control">
                <option value="">All</option>
                @foreach($sections as $key => $label)
                    <option value="{{ $key }}" {{ $filters['section'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sr-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('reports.services') }}" class="btn btn-default">Clear</a>
            <button type="submit" class="btn sx-btn-aqua" formaction="{{ route('reports.services.pdf') }}">Print PDF</button>
        </div>
    </form>
</div>

<div class="sr-cards">
    <div class="sr-total">Total amount<strong>{{ $currencySymbol }} {{ number_format($revenue, 2) }}</strong></div>
    @foreach($sectionTotals as $row)
        <div>{{ $row['label'] }}<strong>{{ $currencySymbol }} {{ number_format($row['revenue'], 2) }}</strong></div>
    @endforeach
    <div class="sr-kg">Total KG<strong>{{ rtrim(rtrim(number_format($kilograms, 3), '0'), '.') }}</strong></div>
    <div>Individual items<strong>{{ rtrim(rtrim(number_format($pieces, 3), '0'), '.') }}</strong></div>
    <div class="sr-due">Outstanding<strong>{{ $currencySymbol }} {{ number_format($outstandingTotal, 2) }}</strong></div>
</div>

<div class="sx-box sx-items-card">
    <div class="sx-items-toolbar">
        <h3 class="sx-box-title" style="margin:0;">Services</h3>
    </div>
    <div class="sx-box-body sx-items-body">
        <div class="table-responsive">
            <table class="table table-bordered sx-gold-table" width="100%">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Category</th>
                        <th>Pricing</th>
                        <th class="sr-num">KG</th>
                        <th class="sr-num">Items</th>
                        <th class="sr-num">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['section'] }}</td>
                            <td>{{ $row['method'] }}</td>
                            <td class="sr-num">{{ $row['kg'] > 0 ? rtrim(rtrim(number_format($row['kg'], 3), '0'), '.') : '—' }}</td>
                            <td class="sr-num">{{ $row['pieces'] > 0 ? rtrim(rtrim(number_format($row['pieces'], 3), '0'), '.') : '—' }}</td>
                            <td class="sr-num">{{ $currencySymbol }} {{ number_format($row['revenue'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No laundry orders in this range.</td></tr>
                    @endforelse
                </tbody>
                @if($services->isNotEmpty())
                    <tfoot>
                        <tr class="sr-total-row">
                            <td colspan="3">Total amount</td>
                            <td class="sr-num">{{ rtrim(rtrim(number_format($kilograms, 3), '0'), '.') }}</td>
                            <td class="sr-num">{{ rtrim(rtrim(number_format($pieces, 3), '0'), '.') }}</td>
                            <td class="sr-num">{{ $currencySymbol }} {{ number_format($revenue, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

<div class="sx-box sx-items-card sr-gap">
    <div class="sx-items-toolbar">
        <h3 class="sx-box-title" style="margin:0;">Outstanding balances</h3>
    </div>
    <div class="sx-box-body sx-items-body">
        <div class="table-responsive">
            <table class="table table-bordered sx-gold-table" width="100%">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th class="sr-num">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($outstanding as $order)
                        <tr>
                            <td>{{ $order->number }}</td>
                            <td>{{ optional($order->customer)->name }}</td>
                            <td class="sr-num">{{ $currencySymbol }} {{ number_format((float) $order->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No balances due in this range.</td></tr>
                    @endforelse
                </tbody>
                @if($outstanding->isNotEmpty())
                    <tfoot>
                        <tr class="sr-total-row">
                            <td colspan="2">Total amount</td>
                            <td class="sr-num">{{ $currencySymbol }} {{ number_format($outstandingTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
