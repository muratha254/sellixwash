@extends('layouts.fleet')

@section('title', 'Transaction Report')

@push('css')
<style>
    .tr-page { margin: -18px; padding: 22px 26px 40px; background: #f3f4f6; min-height: calc(100vh - 64px); }
    .tr-title { margin: 0; font-size: 28px; font-weight: 700; color: #1f2430; }
    .tr-sub { margin: 4px 0 16px; color: #8b93a7; font-size: 14px; }
    .tr-card { background: #fff; border-radius: 16px; box-shadow: 0 8px 24px rgba(31, 36, 48, .06); padding: 16px; }
    .tr-filters { display: grid; grid-template-columns: 1fr 1fr 1.2fr 1fr auto; gap: 12px; align-items: end; }
    .tr-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #344054; }
    .tr-field input, .tr-field select { width: 100%; height: 40px; border: 1px solid #e6e8ee; border-radius: 10px; padding: 0 12px; background: #fff; }
    .tr-actions { display: flex; gap: 8px; }
    .tr-filter, .tr-clear, .tr-pdf { height: 40px; padding: 0 14px; border-radius: 10px; font-weight: 700; white-space: nowrap; }
    .tr-filter { border: 0; background: #1565C0; color: #fff; }
    .tr-filter:hover { background: #0D47A1; }
    .tr-clear { border: 1px solid #d0d5dd; background: #fff; color: #344054; line-height: 38px; display: inline-block; }
    .tr-pdf { border: 0; background: #00BCD4; color: #fff; }
    .tr-pdf:hover { background: #0097A7; }
    .tr-totals { display: flex; gap: 22px; margin: 14px 0; color: #344054; font-size: 14px; }
    .tr-totals strong { font-weight: 700; }
    .tr-totals .fa { color: #98a2b3; margin-left: 4px; }
    .tr-table { width: 100%; border-collapse: collapse; }
    .tr-table th { background: #1565C0; color: #fff; font-size: 12px; font-weight: 700; letter-spacing: .04em; text-align: left; padding: 12px 14px; }
    .tr-table th:first-child { border-radius: 8px 0 0 0; }
    .tr-table th:last-child { border-radius: 0 8px 0 0; }
    .tr-table td { padding: 12px 14px; border-bottom: 1px solid #f0f2f5; font-size: 13px; color: #3a4150; }
    .tr-table tbody tr:hover td { background: #E3F2FD; }
    .tr-link { color: #1565C0; font-weight: 700; }
    .tr-name { text-transform: uppercase; font-weight: 600; }
    .tr-num { text-align: center; font-weight: 700; }
    .tr-on { color: #00a65a; }
    .tr-off { color: #98a2b3; }
    .tr-empty { padding: 28px 0; text-align: center; color: #98a2b3; }
    @media (max-width: 900px) {
        .tr-page { margin: -18px -12px; padding: 16px 12px 28px; }
        .tr-filters { grid-template-columns: 1fr; }
        .tr-table { min-width: 860px; }
    }
</style>
@endpush

@section('content')
<div class="tr-page">
    <h1 class="tr-title">Transaction Report</h1>
    <p class="tr-sub">Filter and view all transactions</p>

    <div class="tr-card">
        <form method="get" action="{{ route('transactions.report') }}">
            <div class="tr-filters">
                <div class="tr-field">
                    <label for="from">From Date</label>
                    <input type="date" name="from" id="from" value="{{ $filters['from'] }}">
                </div>
                <div class="tr-field">
                    <label for="to">To Date</label>
                    <input type="date" name="to" id="to" value="{{ $filters['to'] }}">
                </div>
                <div class="tr-field">
                    <label for="customer_id">Customer</label>
                    <select name="customer_id" id="customer_id">
                        <option value="">All Customers</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ (string) $filters['customer_id'] === (string) $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tr-field">
                    <label for="type">Type</label>
                    <select name="type" id="type">
                        <option value="all" {{ $filters['type'] === 'all' ? 'selected' : '' }}>All</option>
                        <option value="received" {{ $filters['type'] === 'received' ? 'selected' : '' }}>Stock Received</option>
                        <option value="sent" {{ $filters['type'] === 'sent' ? 'selected' : '' }}>Stock Sent</option>
                    </select>
                </div>
                <div class="tr-actions">
                    <button type="submit" class="tr-filter" name="filtered" value="1"><i class="fa fa-filter"></i> Filter</button>
                    <a href="{{ route('transactions.report') }}" class="tr-clear">Clear</a>
                    <button type="submit" class="tr-pdf" formaction="{{ route('transactions.report.pdf') }}"><i class="fa fa-file-pdf-o"></i> Print PDF</button>
                </div>
            </div>
        </form>

        <div class="tr-totals">
            <span>Total Received <strong>{{ $received }}</strong></span>
            <span>Total Sent <strong>{{ $sent }}</strong></span>
            <span>Balance <strong>{{ $received - $sent }}</strong> <i class="fa fa-info-circle" title="Received minus sent"></i></span>
        </div>

        <div class="table-responsive">
            <table class="tr-table">
                <thead>
                    <tr>
                        <th>Tran #</th>
                        <th>Date</th>
                        <th>CC Code</th>
                        <th>Customer</th>
                        <th>Item</th>
                        <th class="tr-num">Received</th>
                        <th class="tr-num">Sent</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @if(! $filtered)
                        <tr>
                            <td colspan="8" class="tr-empty">Please set filter condition. Filter button.</td>
                        </tr>
                    @else
                        @forelse($rows as $row)
                            <tr>
                                <td class="tr-link">#{{ $row['id'] }}</td>
                                <td>{{ $row['date'] }}</td>
                                <td class="tr-link">{{ $row['code'] }}</td>
                                <td class="tr-name">{{ $row['customer'] }}</td>
                                <td class="tr-name">{{ $row['item'] }}</td>
                                <td class="tr-num {{ $row['received'] > 0 ? 'tr-on' : 'tr-off' }}">{{ $row['received'] }}</td>
                                <td class="tr-num {{ $row['sent'] > 0 ? 'tr-on' : 'tr-off' }}">{{ $row['sent'] }}</td>
                                <td></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="tr-empty">No transactions found.</td>
                            </tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
