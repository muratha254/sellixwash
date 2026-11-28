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
    .oo-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; }
    .oo-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; padding: 14px 18px; background: #fafbfc; border-bottom: 1px solid #eef0f3; }
    .oo-field { display: flex; flex-direction: column; min-width: 180px; }
    .oo-field.search { margin-left: auto; min-width: 240px; }
    .oo-field label { margin: 0 0 4px; color: #6b7280; font-size: 12px; font-weight: 600; }
    .oo-field .form-control { height: 36px; }
    .oo-list { padding: 4px 18px 8px; }
    .oo-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 16px 2px; border-bottom: 1px solid #eef0f3; }
    .oo-row:last-child { border-bottom: 0; }
    .oo-name { margin: 0; font-size: 15px; font-weight: 700; color: #1565C0; text-transform: uppercase; }
    .oo-meta { margin: 3px 0 0; color: #6b7280; font-size: 13px; line-height: 1.45; }
    .oo-pill { display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; }
    .oo-pill.waiting { background: #fff4e5; color: #b7791f; }
    .oo-pill.received { background: #e8f7ee; color: #1e7a43; }
    .oo-items { margin: 8px 0 0; color: #243038; font-size: 13px; }
    .oo-actions { display: flex; gap: 8px; flex: none; }
    .oo-empty { margin: 0; padding: 28px 18px 32px; color: #6b7280; text-align: center; }
    @media (max-width: 768px) {
        .oo-field.search { margin-left: 0; }
        .oo-row { flex-direction: column; }
    }
</style>

<div class="oo-card">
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
    <div class="oo-list">
        @forelse($orders as $order)
            @php
                $customer = $order->customer;
                $phone = $order->phone ?: optional($customer)->mobile ?: optional($customer)->phone;
                $sale = $order->sale;
                $received = (bool) $sale;
            @endphp
            <article class="oo-row">
                <div>
                    <h4 class="oo-name">{{ optional($customer)->name ?: 'Customer' }}</h4>
                    <p class="oo-meta">
                        {{ $order->service_name ?: 'Laundry' }}
                        · {{ $order->kindLabel() }}
                        · {{ optional($order->pickup_date)->format('d M Y') }}
                        <span class="oo-pill {{ $received ? 'received' : 'waiting' }}">{{ $received ? 'Received' : 'Waiting' }}</span>
                    </p>
                    @if($phone)<p class="oo-meta"><i class="fa fa-phone"></i> {{ $phone }}</p>@endif
                    @if($order->address)<p class="oo-meta">{{ $order->address }}</p>@endif
                    @if($order->latitude && $order->longitude)
                        <p class="oo-meta"><a href="https://www.google.com/maps?q={{ $order->latitude }},{{ $order->longitude }}" target="_blank" rel="noopener">Open pinned location</a></p>
                    @endif
                    @if($sale)
                        <p class="oo-items">Items received · {{ $sale->number }}</p>
                        @foreach($sale->items as $item)
                            <p class="oo-meta">{{ $item->name }}@if(method_exists($item, 'measureLabel')) · {{ $item->measureLabel() }}@endif</p>
                        @endforeach
                    @endif
                </div>
                <div class="oo-actions">
                    @if($canOperate && ! $received && $order->status !== \App\Models\LaundryPickup::STATUS_CANCELLED)
                        <a class="btn btn-primary btn-sm" href="{{ route('laundry-pos.index', ['pickup' => $order->id]) }}">Take to POS</a>
                    @endif
                    @if($sale)
                        <a class="btn btn-default btn-sm" href="{{ route('laundry-orders.show', $sale) }}">View order</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="oo-empty">No online orders for this filter.</p>
        @endforelse
    </div>
</div>
@endsection
