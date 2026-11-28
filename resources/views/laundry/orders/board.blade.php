@extends('layouts.fleet')

@section('title', 'Order Status')

@section('content')
<style>
    .os-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; background: #fff; border: 1px solid #eceff3; border-radius: 8px; padding: 12px 16px; margin-bottom: 14px; }
    .os-head h1 { margin: 0; font-size: 16px; font-weight: 600; color: #374151; }
    .os-filters { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
    .os-filters select, .os-filters input[type="date"] { height: 34px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; color: #4b5563; padding: 0 10px; font-size: 13px; }
    .os-date { display: inline-flex; align-items: center; gap: 6px; margin: 0; color: #6b7280; font-size: 12px; font-weight: 600; }
    .os-board { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; align-items: stretch; }
    .os-col { background: #fff; border: 1px solid #eceff3; border-radius: 10px; min-height: 62vh; display: flex; flex-direction: column; }
    .os-col.os-over { outline: 2px solid #1565C0; outline-offset: -2px; }
    .os-list { flex: 1; min-height: 80px; }
    .os-card[draggable="true"] { cursor: grab; }
    .os-card.os-dragging { opacity: .45; }
    .os-col-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 14px 14px 8px; }
    .os-col-head strong { font-size: 14px; font-weight: 600; color: #374151; }
    .os-count { min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background: #f3f4f6; color: #6b7280; font-size: 12px; line-height: 22px; text-align: center; }
    .os-empty { color: #9ca3af; font-size: 13px; text-align: center; padding: 28px 10px; }
    .os-card { margin: 0 10px 10px; border: 1px solid #eee; border-radius: 8px; padding: 10px; background: #fff; }
    .os-card a { color: #1565C0; font-weight: 600; }
    .os-view { display: inline-block; margin-top: 8px; border: 1px solid #dbe3ee; border-radius: 6px; padding: 3px 8px; font-size: 12px; }
    .os-card p { margin: 4px 0 0; color: #6b7280; font-size: 12px; }
    .os-card select { width: 100%; margin-top: 8px; height: 30px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 12px; }
    .os-pay { display: inline-block; margin-top: 6px; font-size: 11px; font-weight: 600; }
    .os-pay.paid { color: #00a65a; }
    .os-pay.partial { color: #f39c12; }
    .os-pay.unpaid { color: #dd4b39; }
    @media (max-width: 1100px) { .os-board { grid-template-columns: 1fr; } .os-col { min-height: 0; } }
</style>

<div class="os-head">
    <h1>Order Status</h1>
    <form method="get" action="{{ route('laundry-orders.board') }}" class="os-filters">
        @if($canSwitch)
            <select name="store" aria-label="Store" onchange="this.form.submit()">
                <option value="0" @if($store === 0) selected @endif>All stores</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @if($store === (int) $branch->id) selected @endif>{{ $branch->name }}</option>
                @endforeach
            </select>
        @endif
        <select name="period" aria-label="Date" onchange="this.form.from.value=''; this.form.to.value=''; this.form.submit();">
            @if($fromDate !== '' || $toDate !== '')
                <option value="custom" selected>Custom range</option>
            @endif
            @foreach($periods as $value => $label)
                <option value="{{ $value }}" @if($fromDate === '' && $toDate === '' && $period === $value) selected @endif>{{ $label }}</option>
            @endforeach
        </select>
        <label class="os-date">From
            <input type="date" name="from" value="{{ $fromDate }}" aria-label="From date" onchange="this.form.submit()">
        </label>
        <label class="os-date">To
            <input type="date" name="to" value="{{ $toDate }}" aria-label="To date" onchange="this.form.submit()">
        </label>
        <select name="sort" aria-label="Sort" onchange="this.form.submit()">
            @foreach($sorts as $value => $label)
                <option value="{{ $value }}" @if($sort === $value) selected @endif>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="os-board">
    @foreach($columns as $column)
        <section class="os-col" data-status="{{ $column['status'] }}">
            <div class="os-col-head">
                <strong>{{ $column['label'] }}</strong>
                <span class="os-count">{{ $column['orders']->count() }}</span>
            </div>
            <div class="os-list">
                @foreach($column['orders'] as $order)
                    <article class="os-card" @if($canOperate) draggable="true" data-url="{{ route('laundry-orders.status', $order) }}" data-balance="{{ $order->balance }}" @endif>
                        <a href="{{ route('laundry-orders.show', $order) }}">{{ $order->number }}</a>
                        <p>{{ $order->customerDisplayName() }}</p>
                        <p>{{ $order->due_date ? $order->due_date->format('d M Y') : 'No delivery date' }}</p>
                        <p>{{ $currencySymbol }} {{ number_format((float) $order->total, 2) }}</p>
                        <span class="os-pay {{ $order->payment_status }}">{{ $order->paymentStatusLabel() }}</span>
                        <a class="os-view" href="{{ route('laundry-orders.show', $order) }}">View</a>
                        @if($canOperate)
                            <form method="post" action="{{ route('laundry-orders.status', $order) }}">
                                @csrf
                                <select name="laundry_status" aria-label="Status for {{ $order->number }}" onchange="this.form.submit()">
                                    @foreach($statuses as $value => $label)
                                        <option value="{{ $value }}" @if(($order->laundry_status ?: 'received') === $value) selected @endif @if($value === 'collected' && (float) $order->balance > 0 && ($order->laundry_status ?: 'received') !== 'collected') disabled @endif>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </article>
                @endforeach
                <div class="os-empty" @if($column['orders']->count()) hidden @endif>No orders</div>
            </div>
        </section>
    @endforeach
</div>
@if($canOperate)
<script>
(function () {
    var token = document.querySelector('meta[name="csrf-token"]');
    var dragged = null;

    function refresh(column) {
        var list = column.querySelector('.os-list');
        var count = list.querySelectorAll('.os-card').length;
        column.querySelector('.os-count').textContent = String(count);
        var empty = list.querySelector('.os-empty');
        if (empty) empty.hidden = count > 0;
    }

    document.querySelectorAll('.os-card[draggable="true"]').forEach(function (card) {
        card.addEventListener('dragstart', function (event) {
            if (event.target.closest('a, select, button, input, option')) {
                event.preventDefault();
                return;
            }
            dragged = card;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.getAttribute('data-url') || '');
            card.classList.add('os-dragging');
        });
        card.addEventListener('dragend', function () {
            card.classList.remove('os-dragging');
            document.querySelectorAll('.os-col').forEach(function (column) { column.classList.remove('os-over'); });
        });
    });

    document.querySelectorAll('.os-col').forEach(function (column) {
        column.addEventListener('dragover', function (event) {
            if (!dragged) return;
            event.preventDefault();
            column.classList.add('os-over');
        });
        column.addEventListener('dragleave', function (event) {
            if (!column.contains(event.relatedTarget)) column.classList.remove('os-over');
        });
        column.addEventListener('drop', function (event) {
            event.preventDefault();
            column.classList.remove('os-over');
            if (!dragged) return;
            var status = column.getAttribute('data-status');
            var due = parseFloat(dragged.getAttribute('data-balance') || '0');
            if (status === 'collected' && due > 0) {
                alert('This order cannot be collected until it is fully paid.');
                return;
            }
            var list = column.querySelector('.os-list');
            var previous = dragged.parentNode;
            if (previous === list) return;
            var empty = list.querySelector('.os-empty');
            list.insertBefore(dragged, empty);
            refresh(column);
            if (previous) refresh(previous.closest('.os-col'));
            var select = dragged.querySelector('select[name="laundry_status"]');
            var previousStatus = previous && previous.closest('.os-col') ? previous.closest('.os-col').getAttribute('data-status') : '';
            if (select) select.value = status;
            var body = new FormData();
            body.append('_token', token ? token.content : '');
            body.append('laundry_status', status);
            fetch(dragged.getAttribute('data-url'), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: body
            }).then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (data) {
                    if (!response.ok) {
                        var reason = data && data.message ? data.message : 'The order could not be moved.';
                        throw new Error(reason);
                    }
                    return data;
                });
            }).then(function (data) {
                if (data && data.notice) alert(data.notice);
            }).catch(function (error) {
                if (previous) {
                    var oldEmpty = previous.querySelector('.os-empty');
                    previous.insertBefore(dragged, oldEmpty);
                    refresh(column);
                    refresh(previous.closest('.os-col'));
                }
                if (select && previousStatus) select.value = previousStatus;
                alert(error && error.message ? error.message : 'The order could not be moved.');
            });
        });
    });
})();
</script>
@endif
@endsection
