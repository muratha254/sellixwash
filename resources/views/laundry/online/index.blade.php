@extends('layouts.fleet')

@section('title', 'Online order')

@section('content')
@include('layouts.partials.page-header', [
    'title' => 'Online order',
    'subtitle' => 'Orders customers book from the portal',
    'backUrl' => route('dashboard'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Online order'],
    ],
])

<style>
    .oo-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; padding: 12px 15px; background: #fafbfc; border-bottom: 1px solid #eef0f3; }
    .oo-field { display: flex; flex-direction: column; min-width: 180px; }
    .oo-field.search { margin-left: auto; min-width: 240px; }
    .oo-field label { margin: 0 0 4px; color: #6b7280; font-size: 12px; font-weight: 600; }
    .oo-field .form-control { height: 36px; }
    .oo-name { font-weight: 700; color: #1565C0; text-transform: uppercase; }
    .oo-sub { margin-top: 4px; color: #6b7280; font-size: 12px; line-height: 1.4; }
    .oo-pill { display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; }
    .oo-pill.waiting { background: #fff4e5; color: #b7791f; }
    .oo-pill.received { background: #e8f7ee; color: #1e7a43; }
    .oo-actions { white-space: nowrap; }
    .oo-actions .btn { margin-bottom: 4px; }
    .oo-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 15px; color: #6b7280; font-size: 13px; }
    .oo-pager { display: flex; gap: 6px; }
    .oo-pager a, .oo-pager span { display: inline-block; min-width: 76px; padding: 6px 10px; border-radius: 4px; text-align: center; font-weight: 700; }
    .oo-pager a { background: #1565C0; color: #fff; }
    .oo-pager span { background: #e5e7eb; color: #9ca3af; }
    @media (max-width: 768px) {
        .oo-field.search { margin-left: 0; }
    }
</style>

<div class="sx-box sx-items-card">
    <form method="get" action="{{ route('laundry-online.index') }}" class="oo-filters">
        <div class="oo-field">
            <label for="oo-status">Status</label>
            <select id="oo-status" name="status" class="form-control" onchange="this.form.submit()">
                <option value="all" @if($status === 'all') selected @endif>All orders</option>
                <option value="waiting" @if($status === 'waiting') selected @endif>Waiting</option>
                <option value="received" @if($status === 'received') selected @endif>Received</option>
            </select>
        </div>
        <div class="oo-field search">
            <label for="oo-q" class="sr-only">Search online orders</label>
            <input id="oo-q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search customer, phone, or service">
        </div>
    </form>
    <div class="sx-box-body sx-items-body">
        <div class="table-responsive">
            <table class="table table-bordered sx-gold-table" width="100%">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Service</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Items</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $customer = $order->customer;
                            $phone = $order->phone ?: optional($customer)->mobile ?: optional($customer)->phone;
                            $sale = $order->sale;
                            $received = (bool) $sale;
                        @endphp
                        <tr>
                            <td class="oo-name">{{ optional($customer)->name ?: 'Customer' }}</td>
                            <td>{{ $phone ?: '—' }}</td>
                            <td>{{ $order->service_name ?: 'Laundry' }}</td>
                            <td>{{ $order->kindLabel() }}</td>
                            <td>{{ optional($order->pickup_date)->format('d M Y') ?: '—' }}</td>
                            <td>
                                {{ $order->address ?: '—' }}
                                @if($order->latitude && $order->longitude)
                                    <div class="oo-sub"><a href="https://www.google.com/maps?q={{ $order->latitude }},{{ $order->longitude }}" target="_blank" rel="noopener">Open pinned location</a></div>
                                @endif
                            </td>
                            <td><span class="oo-pill {{ $received ? 'received' : 'waiting' }}">{{ $received ? 'Received' : 'Waiting' }}</span></td>
                            <td>
                                @if($sale)
                                    <div>Items received · {{ $sale->number }}</div>
                                    @foreach($sale->items as $item)
                                        <div class="oo-sub">{{ $item->name }}@if(method_exists($item, 'measureLabel')) · {{ $item->measureLabel() }}@endif</div>
                                    @endforeach
                                @else
                                    —
                                @endif
                            </td>
                            <td class="oo-actions">
                                @if($canOperate && ! $received && $order->status !== \App\Models\LaundryPickup::STATUS_CANCELLED)
                                    <a class="btn btn-primary btn-xs" href="{{ route('laundry-pos.index', ['pickup' => $order->id]) }}">Take to POS</a>
                                @endif
                                @if($sale)
                                    <a class="btn btn-default btn-xs" href="{{ route('laundry-orders.show', $sale) }}">View order</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">No online orders for this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($orders->total() > 0)
        <div class="oo-foot">
            <span>Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</span>
            @if($orders->hasPages())
                <div class="oo-pager">
                    @if($orders->onFirstPage())
                        <span>Previous</span>
                    @else
                        <a href="{{ $orders->previousPageUrl() }}">Previous</a>
                    @endif
                    @if($orders->hasMorePages())
                        <a href="{{ $orders->nextPageUrl() }}">Next</a>
                    @else
                        <span>Next</span>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
