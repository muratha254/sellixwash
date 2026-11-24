@extends('layouts.fleet')

@section('title', 'Order ' . $sale->number)

@section('content')
@php
    $money = $currencySymbol . ' ' . number_format((float) $sale->total, 2);
    $paid = $currencySymbol . ' ' . number_format((float) $sale->paid_amount, 2);
    $balance = $currencySymbol . ' ' . number_format((float) $sale->balance, 2);
    $subtotal = $currencySymbol . ' ' . number_format((float) $sale->subtotal, 2);
    $discount = (float) $sale->discount_amount;
    $hello = $displayName;
    $waText = [
        'picked' => 'Hello ' . $hello . ', we have received your laundry order ' . $sale->number . '.',
        'ready' => 'Hello ' . $hello . ', your laundry order ' . $sale->number . ' is ready for delivery.',
        'delivered' => 'Hello ' . $hello . ', your laundry order ' . $sale->number . ' has been delivered. Thank you.',
    ];
@endphp
<style>
    .od-back { display: inline-block; margin-bottom: 12px; color: #6b7280; font-weight: 600; }
    .od-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 16px; align-items: start; }
    .od-card { background: #fff; border: 1px solid #eceff3; border-radius: 10px; padding: 18px; margin-bottom: 14px; }
    .od-card h1 { margin: 0 0 16px; font-size: 18px; font-weight: 600; }
    .od-top { display: flex; justify-content: space-between; gap: 16px; }
    .od-top h2 { margin: 0; font-size: 22px; font-weight: 700; }
    .od-top p, .od-meta p { margin: 4px 0; color: #6b7280; }
    .od-meta { text-align: right; font-size: 13px; }
    .od-meta b { color: #111827; }
    .od-current { color: #00a65a; font-weight: 700; margin: 14px 0 8px; }
    .od-change { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .od-change span { color: #6b7280; font-size: 13px; }
    .od-change form { margin: 0; }
    .od-change button { border: 1px solid #dbe3ee; background: #f8fafc; color: #3c8dbc; border-radius: 999px; padding: 4px 10px; font-size: 12px; }
    .od-change button:disabled { color: #9ca3af; background: #f3f4f6; cursor: not-allowed; }
    .od-pay-note { margin: 8px 0 0; color: #dd4b39; font-size: 13px; }
    .od-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    .od-table th { text-align: left; font-size: 12px; color: #6b7280; border-bottom: 1px solid #eceff3; padding: 8px; }
    .od-table td { border-bottom: 1px solid #f3f4f6; padding: 8px; }
    .od-table .num, .od-totals { text-align: right; }
    .od-totals { margin-top: 10px; }
    .od-totals p { margin: 2px 0; }
    .od-side h3 { margin: 0 0 12px; font-size: 16px; }
    .od-pay label { display: block; font-size: 12px; color: #6b7280; margin-bottom: 4px; }
    .od-pay input, .od-pay select { width: 100%; height: 34px; border: 1px solid #e5e7eb; border-radius: 6px; padding: 0 8px; margin-bottom: 8px; }
    .od-row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .od-add { width: 100%; background: #00a65a; color: #fff; border: 0; border-radius: 6px; height: 36px; font-weight: 700; }
    .od-pop { position: fixed; inset: 0; z-index: 3000; background: rgba(17, 24, 39, .45); display: flex; align-items: center; justify-content: center; padding: 16px; }
    .od-pop[hidden] { display: none !important; }
    .od-pop-card { position: relative; width: 100%; max-width: 380px; margin: 0; }
    .od-pop-x { position: absolute; top: 8px; right: 10px; border: 0; background: transparent; font-size: 22px; line-height: 1; color: #6b7280; }
    .od-cancel { width: 100%; margin-top: 8px; height: 34px; border: 1px solid #e5e7eb; background: #fff; border-radius: 6px; }
    .od-sums p { display: flex; justify-content: space-between; margin: 4px 0; }
    .od-empty { color: #9ca3af; font-size: 13px; }
    .od-wa { background: #f3fbf6; border-color: #d8f3e4; }
    .od-wa a, .od-actions a { display: block; text-align: center; border-radius: 6px; padding: 8px 10px; margin-top: 8px; font-weight: 700; color: #fff; }
    .od-wa a { background: #00a65a; }
    .od-wa a.disabled { background: #c8e6d4; pointer-events: none; }
    .od-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .od-actions a { margin: 0; background: #3c8dbc; }
    .od-actions a.tag { background: #605ca8; grid-column: 1 / -1; }
    .od-error { color: #dd4b39; font-size: 12px; }
    @media (max-width: 980px) { .od-grid, .od-top { grid-template-columns: 1fr; display: block; } .od-meta { text-align: left; margin-top: 12px; } }
</style>

<a class="od-back" href="{{ route('laundry-orders.index') }}"><i class="fa fa-arrow-left"></i> Orders</a>

<div class="od-grid">
    <div>
        <section class="od-card">
            <h1><i class="fa fa-file-text-o"></i> Order Details</h1>
            <div class="od-top">
                <div>
                    <h2>{{ $displayName }}</h2>
                    <p>Phone: {{ $phone !== '' ? $phone : '—' }}</p>
                    @if(optional($sale->customer)->name && optional($sale->customer)->name !== $displayName)
                        <p>Customer: {{ $sale->customer->name }}</p>
                    @endif
                </div>
                <div class="od-meta">
                    <p>Order ID: <b>{{ $sale->number }}</b></p>
                    <p>Order Date: <b>{{ optional($sale->sale_date)->format('d M Y') }}</b></p>
                    <p>Delivery Date: <b>{{ optional($sale->due_date)->format('d M Y') ?: '—' }}</b></p>
                    <p>Shelf #: <b>{{ $details['shelf'] !== '' ? $details['shelf'] : '—' }}</b>
                        @if($canOperate)
                            <a href="{{ route('laundry-orders.edit', $sale) }}" aria-label="Edit order"><i class="fa fa-pencil"></i></a>
                        @endif
                    </p>
                </div>
            </div>

            <p class="od-current"><i class="fa fa-check"></i> Current {{ $statuses[$statusKey] ?? $statusKey }}</p>
            @if($canOperate)
                <div class="od-change">
                    <span>Change to</span>
                    @foreach($statuses as $key => $label)
                        @if($key !== $statusKey)
                            @if($key === 'collected' && (float) $sale->balance > 0)
                                <button type="button" disabled title="Pay the balance before collection">{{ $label }}</button>
                            @else
                                <form method="post" action="{{ route('laundry-orders.status', $sale) }}">
                                    @csrf
                                    <input type="hidden" name="laundry_status" value="{{ $key }}">
                                    <button type="submit">{{ $label }}</button>
                                </form>
                            @endif
                        @endif
                    @endforeach
                </div>
                @if((float) $sale->balance > 0)
                    <p class="od-pay-note">Pay the {{ $balance }} balance before this order can be collected.</p>
                @endif
            @endif

            <table class="od-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Service Name</th>
                        <th>Size</th>
                        <th class="num">Rate</th>
                        <th class="num">Qty</th>
                        <th class="num">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sale->items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->size ?: '—' }}</td>
                            <td class="num">{{ $currencySymbol }} {{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="num">{{ $item->measureLabel() }}</td>
                            <td class="num">{{ $currencySymbol }} {{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="od-totals">
                <p>Subtotal: <b>{{ $subtotal }}</b></p>
                @if($discount > 0)
                    <p>Discount: <b>{{ $currencySymbol }} {{ number_format($discount, 2) }}</b></p>
                @endif
                <p>Grand Total: <b>{{ $money }}</b></p>
                <p>Payable: <b>{{ $balance }}</b></p>
            </div>
            @if($details['note'] !== '' || $details['instructions'] !== '')
                <p style="margin-top:12px;color:#6b7280;">
                    @if($details['note'] !== '') Note: {{ $details['note'] }} @endif
                    @if($details['instructions'] !== '') Instructions: {{ $details['instructions'] }} @endif
                </p>
            @endif
        </section>
    </div>

    <aside class="od-side">
        <section class="od-card">
            <h3>Payments</h3>
            @if($canOperate && (float) $sale->balance > 0)
                <button type="button" class="od-add" id="od-open-pay">Add Payment</button>
                <div class="od-pop" id="od-pop" @if(! $errors->has('amount')) hidden @endif>
                    <form class="od-card od-pop-card od-pay" method="post" action="{{ route('laundry-orders.pay', $sale) }}">
                        @csrf
                        <button type="button" class="od-pop-x" data-close aria-label="Close">&times;</button>
                        <h3>Amount paid</h3>
                        <label for="od-amount">Amount paid</label>
                        <input id="od-amount" type="number" name="amount" min="0.01" step="0.01" max="{{ number_format((float) $sale->balance, 2, '.', '') }}" value="{{ old('amount') }}" placeholder="0.00" required>
                        <p class="od-empty">Balance due {{ $balance }}. Type the amount the client paid.</p>
                        <div class="od-row2">
                            <div>
                                <label for="od-method">Method</label>
                                <select id="od-method" name="method">
                                    @foreach($methods as $key => $label)
                                        <option value="{{ $key }}" @if(old('method', 'cash') === $key) selected @endif>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="od-date">Date</label>
                                <input id="od-date" type="date" name="paid_at" value="{{ old('paid_at', now()->toDateString()) }}">
                            </div>
                        </div>
                        <label for="od-notes">Notes</label>
                        <input id="od-notes" type="text" name="notes" maxlength="255" placeholder="Optional" value="{{ old('notes') }}">
                        @error('amount') <p class="od-error">{{ $message }}</p> @enderror
                        <button class="od-add" type="submit">Save payment</button>
                        <button type="button" class="od-cancel" data-close>Cancel</button>
                    </form>
                </div>
            @endif

            @forelse($sale->payments as $payment)
                <p>{{ optional($payment->paid_at)->format('d M Y') }} · {{ $methods[$payment->method] ?? $payment->method }} · {{ $currencySymbol }} {{ number_format((float) $payment->amount, 2) }}</p>
                @if($payment->notes)
                    <p class="od-empty">{{ $payment->notes }}</p>
                @endif
            @empty
                <p class="od-empty">No payments yet.</p>
            @endforelse

            <div class="od-sums">
                <p><span>Total Paid:</span> <b>{{ $paid }}</b></p>
                <p><span>Payable:</span> <b>{{ $money }}</b></p>
                <p><span>Balance:</span> <b>{{ $balance }}</b></p>
            </div>
        </section>

        <section class="od-card od-wa">
            <h3><i class="fa fa-whatsapp"></i> WhatsApp</h3>
            @if($whatsapp)
                <a target="_blank" rel="noopener" href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode($waText['picked']) }}">Send Picked Up</a>
                <a target="_blank" rel="noopener" href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode($waText['ready']) }}">Ready for Delivery</a>
                <a target="_blank" rel="noopener" href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode($waText['delivered']) }}">Delivered</a>
            @else
                <p class="od-empty">Add a phone number on the customer to send WhatsApp.</p>
                <a class="disabled" href="#">Send Picked Up</a>
                <a class="disabled" href="#">Ready for Delivery</a>
                <a class="disabled" href="#">Delivered</a>
            @endif
        </section>

        <section class="od-card">
            <div class="od-actions">
                <a href="{{ route('laundry-orders.receipt', $sale) }}">Receipt</a>
                <a href="{{ route('laundry-orders.receipt.pdf', $sale) }}">PDF</a>
                <a class="tag" href="{{ route('laundry-orders.tag', $sale) }}">Tag</a>
            </div>
        </section>
    </aside>
</div>
<script>
(function () {
    var pop = document.getElementById('od-pop');
    var open = document.getElementById('od-open-pay');
    var amount = document.getElementById('od-amount');
    if (!pop || !open || !amount) return;
    document.body.appendChild(pop);
    function show() {
        pop.hidden = false;
        setTimeout(function () { amount.focus(); amount.select(); }, 30);
    }
    function hide() { pop.hidden = true; }
    open.addEventListener('click', function () {
        amount.value = '';
        show();
    });
    pop.addEventListener('click', function (event) {
        if (event.target === pop || event.target.hasAttribute('data-close')) hide();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !pop.hidden) hide();
    });
    if (!pop.hidden) show();
})();
</script>
@endsection
