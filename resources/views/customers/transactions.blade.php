@extends('layouts.fleet')

@section('title', $customer->name . ' | Transactions')

@section('content')
@include('layouts.partials.page-header', [
    'title' => $customer->name,
    'subtitle' => $customer->displayCode() . ' · Transactions',
    'backUrl' => route('customers.index'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Customers', 'url' => route('customers.index')],
        ['label' => $customer->name],
    ],
])

<style>
    .ct-totals { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 14px; }
    .ct-card { flex: 1; min-width: 160px; background: #fff; border: 1px solid #e5e7eb; border-top: 3px solid #1565C0; border-radius: 8px; padding: 12px 14px; }
    .ct-card.paid { border-top-color: #00a65a; }
    .ct-card.due { border-top-color: #dd4b39; }
    .ct-card span { display: block; color: #64748b; font-size: 12px; font-weight: 700; text-transform: uppercase; }
    .ct-card strong { font-size: 22px; color: #243038; }
    .ct-sub { margin-top: 4px; color: #64748b; font-size: 12px; }
    .ct-foot { padding: 12px 15px; color: #6b7280; font-size: 13px; }
</style>

<div class="ct-totals">
    <div class="ct-card">
        <span>Billed</span>
        <strong>{{ $currencySymbol }} {{ number_format($billed, 2) }}</strong>
    </div>
    <div class="ct-card paid">
        <span>Paid</span>
        <strong>{{ $currencySymbol }} {{ number_format($paid, 2) }}</strong>
    </div>
    <div class="ct-card due">
        <span>Balance</span>
        <strong>{{ $currencySymbol }} {{ number_format($due, 2) }}</strong>
    </div>
</div>

<div class="sx-box sx-items-card">
    <div class="sx-items-toolbar">
        <h3 class="sx-box-title" style="margin:0;">Transactions</h3>
    </div>
    <div class="sx-box-body sx-items-body">
        <div class="table-responsive">
            <table class="table table-bordered sx-gold-table" width="100%">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Services</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Payment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $services = $order->items->map(function ($item) {
                                $label = $item->name;
                                if (method_exists($item, 'measureLabel') && $item->measureLabel() !== '') {
                                    $label .= ' · ' . $item->measureLabel();
                                }
                                return $label;
                            })->implode(', ');
                        @endphp
                        <tr>
                            <td>
                                @if($canOpenOrder)
                                    <a href="{{ route('laundry-orders.show', $order) }}" class="sx-item-name-link">{{ $order->number }}</a>
                                @else
                                    {{ $order->number }}
                                @endif
                            </td>
                            <td>{{ optional($order->sale_date)->format('d M Y') ?: '—' }}</td>
                            <td>{{ $services !== '' ? $services : '—' }}</td>
                            <td>{{ $currencySymbol }} {{ number_format((float) $order->total, 2) }}</td>
                            <td>{{ $currencySymbol }} {{ number_format((float) $order->paid_amount, 2) }}</td>
                            <td>{{ $currencySymbol }} {{ number_format((float) $order->balance, 2) }}</td>
                            <td>{{ $order->paymentStatusLabel() }}</td>
                            <td>{{ \App\Support\LaundryCatalog::statusLabel((string) ($order->laundry_status ?: 'received')) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">No transactions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($orders->total() > 0)
        <div class="ct-foot">Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</div>
    @endif
</div>
@endsection
