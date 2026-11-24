@extends('layouts.fleet')

@section('title', 'Dashboard')

@push('css')
<style>
    .ld-dash { color: #333; }
    .ld-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 16px; }
    .ld-head h1 { margin: 0; font-size: 24px; font-weight: 700; }
    .ld-head p { margin: 2px 0 0; color: #777; }
    .ld-branch select { height: 34px; border: 1px solid #d2d6de; border-radius: 3px; padding: 0 8px; }
    .ld-pipeline { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    .ld-pipe { display: flex; gap: 12px; align-items: center; background: #fff; border: 1px solid #d2d6de; border-radius: 3px; padding: 14px; color: inherit; text-decoration: none; min-height: 86px; }
    .ld-pipe:hover, .ld-pipe:focus { text-decoration: none; color: inherit; border-color: #c9a027; }
    .ld-pipe i { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex: none; }
    .ld-pipe strong { display: block; font-size: 26px; line-height: 1; }
    .ld-pipe b { display: block; margin-top: 4px; font-size: 13px; }
    .ld-pipe span { display: block; color: #777; font-size: 12px; }
    .ld-gold { background: #f8f1dc; color: #c9a027; }
    .ld-purple { background: #efeaf8; color: #605ca8; }
    .ld-blue { background: #e8f3fa; color: #3c8dbc; }
    .ld-aqua { background: #e5f7fc; color: #00c0ef; }
    .ld-green { background: #e8f6ee; color: #00a65a; }
    .ld-card { background: #fff; border: 1px solid #d2d6de; border-radius: 3px; padding: 16px; margin-bottom: 14px; }
    .ld-card h2 { margin: 0; font-size: 16px; font-weight: 700; }
    .ld-card-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .ld-legend { display: flex; gap: 14px; color: #666; font-size: 12px; }
    .ld-legend i { display: inline-block; width: 18px; height: 3px; margin-right: 5px; vertical-align: middle; }
    .ld-chart { width: 100%; height: 240px; }
    .ld-split { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .ld-donut-wrap { display: flex; align-items: center; gap: 18px; }
    .ld-donut { width: 150px; height: 150px; border-radius: 50%; position: relative; flex: none; }
    .ld-donut::after { content: ""; position: absolute; inset: 38px; background: #fff; border-radius: 50%; }
    .ld-donut-label { position: absolute; inset: 48px; z-index: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; font-size: 10px; color: #777; }
    .ld-donut-label strong { color: #333; font-size: 13px; }
    .ld-key { list-style: none; margin: 0; padding: 0; flex: 1; }
    .ld-key li { display: flex; justify-content: space-between; gap: 8px; background: #f7f7f7; border-radius: 3px; padding: 8px 10px; margin-bottom: 8px; }
    .ld-key b { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 6px; }
    .ld-bar { display: flex; height: 14px; border-radius: 8px; overflow: hidden; background: #f4f4f4; margin: 8px 0 14px; }
    .ld-bar span { display: block; height: 100%; }
    .ld-status-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 16px; }
    .ld-status-grid div { font-size: 13px; }
    .ld-status-grid strong { float: right; }
    .ld-cash { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; }
    .ld-cash div { border-radius: 3px; padding: 14px; background: #f7f7f7; }
    .ld-cash .cash { background: #e8f6ee; }
    .ld-cash .bank { background: #e8f3fa; }
    .ld-cash .total { background: #f8f1dc; }
    .ld-cash span { display: block; color: #777; font-size: 12px; letter-spacing: .04em; }
    .ld-cash strong { font-size: 22px; }
    .ld-neg { color: #dd4b39; }
    .ld-month { color: #777; font-size: 12px; }
    @media (max-width: 1100px) {
        .ld-pipeline, .ld-split, .ld-cash { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
@php
    $money = function ($amount) use ($currencySymbol) {
        return $currencySymbol . ' ' . number_format((float) $amount, 2);
    };
    $graph = $salesGraph ?? [];
    $maxGraph = 1;
    foreach ($graph as $point) {
        $maxGraph = max($maxGraph, (float) $point['sales'], (float) $point['costs']);
    }
    $chartW = 640;
    $chartH = 200;
    $padL = 36;
    $padB = 24;
    $step = count($graph) > 1 ? ($chartW - $padL - 10) / (count($graph) - 1) : 0;
    $xy = function ($index, $value) use ($maxGraph, $chartH, $padL, $padB, $step) {
        $x = $padL + ($index * $step);
        $y = ($chartH - $padB) - (((float) $value / $maxGraph) * ($chartH - $padB - 10));

        return round($x, 1) . ',' . round($y, 1);
    };
    $salesPoints = [];
    $costPoints = [];
    foreach ($graph as $index => $point) {
        $salesPoints[] = $xy($index, $point['sales']);
        $costPoints[] = $xy($index, $point['costs']);
    }
    $splitTotal = max(0.01, (float) ($salesSplit['total'] ?? 0));
    $deliveredPct = ((float) ($salesSplit['delivered'] ?? 0) / $splitTotal) * 100;
    $pipelineTotal = max(1, array_sum($pipeline ?? []));
    $slices = [
        ['key' => 'pending', 'label' => 'Pending', 'color' => '#c9a027'],
        ['key' => 'factory', 'label' => 'Washing / drying', 'color' => '#605ca8'],
        ['key' => 'ironing', 'label' => 'Ironing / folding', 'color' => '#3c8dbc'],
        ['key' => 'ready', 'label' => 'Ready', 'color' => '#00c0ef'],
        ['key' => 'delivered_unpaid', 'label' => 'Collected unpaid', 'color' => '#00a65a'],
    ];
@endphp

<div class="ld-dash" data-tour="dashboard">
    <div class="ld-head">
        <div>
            <h1>Dashboard</h1>
            <p>Overview of your laundry operations</p>
        </div>
        @if($branches->count() > 1)
            <form method="get" action="{{ route('dashboard') }}" class="ld-branch">
                <select name="branch_id" onchange="this.form.submit()" aria-label="Branch">
                    @foreach($branches as $option)
                        <option value="{{ $option->id }}" @if($branch && (int) $branch->id === (int) $option->id) selected @endif>{{ $option->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="ld-pipeline">
        <a class="ld-pipe" href="{{ route('laundry-orders.index', ['status' => 'received']) }}">
            <i class="fa fa-clock-o ld-gold"></i>
            <div>
                <strong>{{ $pipeline['pending'] }}</strong>
                <b>Pending orders</b>
                <span>Awaiting processing</span>
            </div>
        </a>
        <a class="ld-pipe" href="{{ route('laundry-orders.index', ['status' => 'washing']) }}">
            <i class="fa fa-cog ld-purple"></i>
            <div>
                <strong>{{ $pipeline['factory'] }}</strong>
                <b>Washing &amp; drying</b>
                <span>In process</span>
            </div>
        </a>
        <a class="ld-pipe" href="{{ route('laundry-orders.index', ['status' => 'ironing']) }}">
            <i class="fa fa-magic ld-blue"></i>
            <div>
                <strong>{{ $pipeline['ironing'] }}</strong>
                <b>Ironing &amp; folding</b>
                <span>Ironing / folding</span>
            </div>
        </a>
        <a class="ld-pipe" href="{{ route('laundry-orders.index', ['status' => 'ready']) }}">
            <i class="fa fa-truck ld-aqua"></i>
            <div>
                <strong>{{ $pipeline['ready'] }}</strong>
                <b>Ready for collection</b>
                <span>Awaiting pickup</span>
            </div>
        </a>
        <a class="ld-pipe" href="{{ route('laundry-orders.index', ['status' => 'collected']) }}">
            <i class="fa fa-check-square-o ld-green"></i>
            <div>
                <strong>{{ $pipeline['delivered_unpaid'] }}</strong>
                <b>Collected unpaid</b>
                <span>Collected, not yet paid</span>
            </div>
        </a>
    </div>

    <section class="ld-card">
        <div class="ld-card-head">
            <h2><i class="fa fa-line-chart ld-blue"></i> Sales <span data-metric="transactions">{{ (int) $totalTrans }}</span></h2>
            <div class="ld-legend">
                <span><i style="background:#3c8dbc"></i>Sales</span>
                <span><i style="background:#f39c12"></i>Expenses + purchases</span>
            </div>
        </div>
        <svg class="ld-chart" viewBox="0 0 {{ $chartW }} {{ $chartH }}" role="img" aria-label="Sales and costs for the last 14 days">
            <line x1="{{ $padL }}" y1="{{ $chartH - $padB }}" x2="{{ $chartW - 8 }}" y2="{{ $chartH - $padB }}" stroke="#d2d6de"/>
            <polyline fill="none" stroke="#3c8dbc" stroke-width="2" points="{{ implode(' ', $salesPoints) }}"/>
            <polyline fill="none" stroke="#f39c12" stroke-width="2" points="{{ implode(' ', $costPoints) }}"/>
            @foreach($graph as $index => $point)
                @if($index % 2 === 0)
                    <text x="{{ $padL + ($index * $step) }}" y="{{ $chartH - 6 }}" font-size="10" text-anchor="middle" fill="#777">{{ $point['label'] }}</text>
                @endif
            @endforeach
        </svg>
    </section>

    <div class="ld-split">
        <section class="ld-card">
            <h2><i class="fa fa-pie-chart ld-green"></i> Total sales</h2>
            <div class="ld-donut-wrap">
                <div class="ld-donut" style="background: conic-gradient(#00a65a 0 {{ $deliveredPct }}%, #f39c12 {{ $deliveredPct }}% 100%);">
                    <div class="ld-donut-label">Total sales<strong>{{ $money($salesSplit['total']) }}</strong></div>
                </div>
                <ul class="ld-key">
                    <li><span><b style="background:#00a65a"></b>Collected</span><span>{{ $money($salesSplit['delivered']) }}</span></li>
                    <li><span><b style="background:#f39c12"></b>Not collected</span><span>{{ $money($salesSplit['undelivered']) }}</span></li>
                </ul>
            </div>
        </section>
        <section class="ld-card">
            <div class="ld-card-head">
                <h2>Order status overview</h2>
            </div>
            <div class="ld-bar">
                @foreach($slices as $slice)
                    <span style="width: {{ ((int) $pipeline[$slice['key']] / $pipelineTotal) * 100 }}%; background: {{ $slice['color'] }};"></span>
                @endforeach
            </div>
            <div class="ld-status-grid">
                @foreach($slices as $slice)
                    @php $count = (int) $pipeline[$slice['key']]; @endphp
                    <div><b style="color: {{ $slice['color'] }};">●</b> {{ $slice['label'] }} <strong>{{ $count }}</strong></div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="ld-card">
        <div class="ld-card-head">
            <h2><i class="fa fa-money ld-green"></i> Cash flow summary</h2>
            <span class="ld-month">This month</span>
        </div>
        <div class="ld-cash">
            <div class="cash"><span>CASH</span><strong class="{{ $cashFlow['cash'] < 0 ? 'ld-neg' : '' }}">{{ $money($cashFlow['cash']) }}</strong></div>
            <div class="bank"><span>BANK</span><strong class="{{ $cashFlow['bank'] < 0 ? 'ld-neg' : '' }}">{{ $money($cashFlow['bank']) }}</strong></div>
            <div class="total"><span>TOTAL</span><strong class="{{ $cashFlow['total'] < 0 ? 'ld-neg' : '' }}">{{ $money($cashFlow['total']) }}</strong></div>
        </div>
    </section>
</div>
@endsection
