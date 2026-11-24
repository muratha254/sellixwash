@extends('layouts.fleet')

@section('title', 'Daily Report')

@push('css')
<style>
    .dr-page { margin: -18px; padding: 22px 26px 40px; background: #f6f0e6; min-height: calc(100vh - 64px); }
    .dr-title { margin: 0; font-size: 28px; font-weight: 700; color: #1f2430; }
    .dr-sub { margin: 4px 0 16px; color: #8b93a7; font-size: 14px; }
    .dr-card { background: #fff; border-radius: 16px; box-shadow: 0 8px 24px rgba(31, 36, 48, .06); padding: 16px; }
    .dr-filters { display: grid; grid-template-columns: 1fr 1fr 1.3fr auto; gap: 12px; align-items: end; margin-bottom: 14px; }
    .dr-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #344054; }
    .dr-field input, .dr-field select { width: 100%; height: 40px; border: 1px solid #e6e8ee; border-radius: 10px; padding: 0 12px; background: #fff; }
    .dr-actions { display: flex; gap: 8px; }
    .dr-clear, .dr-pdf { height: 40px; padding: 0 14px; border-radius: 10px; font-weight: 700; white-space: nowrap; }
    .dr-clear { border: 1px solid #d0d5dd; background: #fff; color: #344054; line-height: 38px; display: inline-block; }
    .dr-pdf { border: 0; background: #5b4dff; color: #fff; }
    .dr-table { width: 100%; border-collapse: collapse; }
    .dr-table th { background: #a56b32; color: #fff; font-size: 12px; font-weight: 700; letter-spacing: .04em; text-align: left; padding: 12px 14px; }
    .dr-table th:first-child { border-radius: 8px 0 0 0; }
    .dr-table th:last-child { border-radius: 0 8px 0 0; }
    .dr-table td { padding: 11px 14px; border-bottom: 1px solid #f0f2f5; font-size: 13px; color: #3a4150; }
    .dr-item { text-transform: uppercase; font-weight: 600; }
    .dr-num { text-align: center; font-weight: 700; }
    .dr-on { color: #16a34a; }
    .dr-off { color: #98a2b3; }
    .dr-due { color: #d97706; }
    .dr-pending { color: #d97706; font-weight: 700; }
    .dr-cleared { color: #16a34a; font-weight: 700; }
    .dr-empty { padding: 28px 0; text-align: center; color: #98a2b3; }
    @media (max-width: 900px) {
        .dr-page { margin: -18px -12px; padding: 16px 12px 28px; }
        .dr-filters { grid-template-columns: 1fr; }
        .dr-table { min-width: 720px; }
    }
</style>
@endpush

@section('content')
<div class="dr-page">
    <h1 class="dr-title">Daily Report</h1>
    <p class="dr-sub">Item-wise daily status (Received, Sent &amp; Due)</p>

    <div class="dr-card">
        <form method="get" action="{{ route('reports.daily') }}" id="dr-form">
            <div class="dr-filters">
                <div class="dr-field">
                    <label for="from">From Date</label>
                    <input type="date" name="from" id="from" value="{{ $filters['from'] }}" onchange="this.form.submit()">
                </div>
                <div class="dr-field">
                    <label for="to">To Date</label>
                    <input type="date" name="to" id="to" value="{{ $filters['to'] }}" onchange="this.form.submit()">
                </div>
                <div class="dr-field">
                    <label for="customer_id">Customer</label>
                    <select name="customer_id" id="customer_id" onchange="this.form.submit()">
                        <option value="">All Customers</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ (string) $filters['customer_id'] === (string) $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="dr-actions">
                    <a href="{{ route('reports.daily') }}" class="dr-clear">Clear</a>
                    <button type="submit" class="dr-pdf" formaction="{{ route('reports.daily.pdf') }}"><i class="fa fa-file-pdf-o"></i> Print PDF</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="dr-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th class="dr-num">Received</th>
                        <th class="dr-num">Sent</th>
                        <th class="dr-num">Due (Pending)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="dr-item">{{ $row['item'] }}</td>
                            <td class="dr-num {{ $row['received'] > 0 ? 'dr-on' : 'dr-off' }}">{{ $row['received'] }}</td>
                            <td class="dr-num {{ $row['sent'] > 0 ? 'dr-on' : 'dr-off' }}">{{ $row['sent'] }}</td>
                            <td class="dr-num {{ $row['due'] > 0 ? 'dr-due' : 'dr-off' }}">{{ $row['due'] }}</td>
                            <td class="{{ $row['status'] === 'Pending' ? 'dr-pending' : 'dr-cleared' }}">{{ $row['status'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="dr-empty">No items in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
