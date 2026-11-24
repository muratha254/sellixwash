@extends('layouts.fleet')

@section('title', 'Laundry Orders')

@section('content')
@php
    $statusClass = [
        'received' => 'label-primary',
        'washing' => 'label-info',
        'drying' => 'label-info',
        'ironing' => 'label-warning',
        'folding' => 'label-warning',
        'ready' => 'label-success',
        'collected' => 'label-success',
    ];
    $paymentClass = [
        'paid' => 'label-success',
        'partial' => 'label-warning',
        'unpaid' => 'label-danger',
    ];
@endphp
<style>
    .lo-pay-row { display: flex; gap: 12px; margin-bottom: 12px; }
    .lo-pay-card { flex: 1; background: #fff; border: 1px solid #d2d6de; border-top: 3px solid #00a65a; border-radius: 3px; padding: 12px 14px; }
    .lo-pay-card.partial { border-top-color: #f39c12; }
    .lo-pay-card.unpaid { border-top-color: #dd4b39; }
    .lo-pay-card span { display: block; color: #777; font-size: 12px; text-transform: uppercase; }
    .lo-pay-card strong { font-size: 22px; }
    @media (max-width: 768px) { .lo-pay-row { flex-direction: column; } }
</style>
<div class="lo-pay-row">
    <div class="lo-pay-card">
        <span>Paid</span>
        <strong>{{ $currencySymbol }} {{ number_format($paidAmount, 2) }}</strong>
    </div>
    <div class="lo-pay-card partial">
        <span>Partially paid</span>
        <strong>{{ $currencySymbol }} {{ number_format($partialAmount, 2) }}</strong>
    </div>
    <div class="lo-pay-card unpaid">
        <span>Unpaid</span>
        <strong>{{ $currencySymbol }} {{ number_format($unpaidAmount, 2) }}</strong>
    </div>
</div>
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Laundry Orders</h3>
        <p class="help-block" style="margin:6px 0 0;">Set the status from the list. An ironing-only order does not need washing or drying.</p>
        <form method="get" action="{{ route('laundry-orders.index') }}" class="form-inline" style="margin-top:10px; margin-bottom:14px; padding-bottom:8px; text-align:right;">
            <div class="form-group" style="margin-right:8px; margin-bottom:6px;">
                <label class="sr-only" for="lo-from">From</label>
                <input id="lo-from" type="date" name="from" value="{{ $from }}" class="form-control input-sm" title="From">
            </div>
            <div class="form-group" style="margin-right:8px; margin-bottom:6px;">
                <label class="sr-only" for="lo-to">To</label>
                <input id="lo-to" type="date" name="to" value="{{ $to }}" class="form-control input-sm" title="To">
            </div>
            <div class="form-group" style="margin-right:8px; margin-bottom:6px;">
                <label class="sr-only" for="lo-customer">Customer name</label>
                <input id="lo-customer" type="text" name="customer" value="{{ $customer }}" class="form-control input-sm" placeholder="Customer name">
            </div>
            <div class="form-group" style="margin-right:8px; margin-bottom:6px;">
                <label class="sr-only" for="lo-status">Status</label>
                <select id="lo-status" name="status" class="form-control input-sm">
                    <option value="">All statuses</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            @if($customer !== '' || $status !== '' || $from !== '' || $to !== '')
                <a href="{{ route('laundry-orders.index') }}" class="btn btn-default btn-sm">Clear</a>
            @endif
        </form>
    </div>
    <div class="box-body">
        <div class="table-responsive">
            <table class="table table-bordered sx-gold-table" width="100%">
                <thead>
                    <tr>
                        <th class="sx-check-col"><input type="checkbox" id="lo-check-all"></th>
                        <th>Order No</th>
                        <th>Customer</th>
                        <th>Received</th>
                        <th>Collection</th>
                        <th>Services</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $serviceNames = $order->items->pluck('name')->take(2)->implode(', ');
                            if ($order->items->count() > 2) {
                                $serviceNames .= ' +' . ($order->items->count() - 2);
                            }
                            $statusKey = $order->laundry_status ?: 'received';
                        @endphp
                        <tr>
                            <td class="sx-check-col"><input type="checkbox" class="lo-row-check" value="{{ $order->id }}"></td>
                            <td><a href="{{ route('laundry-orders.show', $order) }}" class="sx-item-name-link">{{ $order->number }}</a></td>
                            <td>{{ optional($order->customer)->name ?: '—' }}</td>
                            <td>{{ optional($order->sale_date)->format('d M Y') }}</td>
                            <td>{{ optional($order->due_date)->format('d M Y') ?: '—' }}</td>
                            <td>{{ $serviceNames ?: '—' }}</td>
                            <td>{{ $currencySymbol }} {{ number_format((float) $order->total, 2) }}</td>
                            <td>{{ $currencySymbol }} {{ number_format((float) $order->paid_amount, 2) }}</td>
                            <td>{{ $currencySymbol }} {{ number_format((float) $order->balance, 2) }}</td>
                            <td><span class="label {{ $paymentClass[$order->payment_status] ?? 'label-default' }}">{{ $order->paymentStatusLabel() }}</span></td>
                            <td>
                                @if($canOperate)
                                    <form method="post" action="{{ route('laundry-orders.status', $order) }}">
                                        @csrf
                                        <select name="laundry_status" class="form-control input-sm" onchange="this.form.submit()" style="min-width:160px;">
                                            @foreach($statuses as $key => $label)
                                                <option value="{{ $key }}" {{ $statusKey === $key ? 'selected' : '' }} @if($key === 'collected' && (float) $order->balance > 0 && $statusKey !== 'collected') disabled @endif>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @else
                                    <span class="label {{ $statusClass[$statusKey] ?? 'label-default' }}">{{ $statuses[$statusKey] ?? $statusKey }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        Action <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right sx-action-menu">
                                        <li><a href="{{ route('laundry-orders.show', $order) }}"><i class="fa fa-eye"></i> View</a></li>
                                        @if($canOperate)
                                            <li><a href="{{ route('laundry-orders.edit', $order) }}"><i class="fa fa-pencil"></i> Edit order</a></li>
                                        @endif
                                        <li><a href="{{ route('laundry-orders.receipt', $order) }}"><i class="fa fa-file-text-o"></i> View receipt</a></li>
                                        <li><a href="{{ route('laundry-orders.receipt.pdf', $order) }}"><i class="fa fa-download"></i> Download PDF</a></li>
                                        @if($canOperate && (float) $order->balance > 0)
                                                <li class="divider"></li>
                                                <li>
                                                    <a href="#" class="lo-pay"
                                                        data-url="{{ route('laundry-orders.pay', $order) }}"
                                                        data-balance="{{ $order->balance }}"
                                                        data-due="{{ $currencySymbol }} {{ number_format((float) $order->balance, 2) }}"
                                                        data-number="{{ $order->number }}">
                                                        <i class="fa fa-money"></i> Take payment
                                                    </a>
                                                </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12">{{ ($customer !== '' || $status !== '' || $from !== '' || $to !== '') ? 'No laundry orders match this filter.' : 'No laundry orders yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="lo-pay-modal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="lo-pay-form" method="post">
            @csrf
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Take payment <span id="lo-pay-number"></span></h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="lo-pay-amount">Amount paid</label>
                    <input id="lo-pay-amount" class="form-control" type="number" name="amount" min="0.01" step="0.01" placeholder="0.00" required>
                    <p id="lo-pay-due" class="help-block" style="margin-bottom:0;">Type the amount the client paid.</p>
                </div>
                <div class="form-group">
                    <label for="lo-pay-method">Method</label>
                    <select id="lo-pay-method" class="form-control" name="method">
                        @foreach($methods as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save payment</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var all = document.getElementById('lo-check-all');
    if (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('.lo-row-check').forEach(function (box) { box.checked = all.checked; });
        });
    }
    document.querySelectorAll('.lo-pay').forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            var form = document.getElementById('lo-pay-form');
            form.action = link.getAttribute('data-url');
            var amount = document.getElementById('lo-pay-amount');
            amount.max = link.getAttribute('data-balance');
            amount.value = '';
            document.getElementById('lo-pay-due').textContent = 'Balance due ' + link.getAttribute('data-due') + '. Type the amount the client paid.';
            document.getElementById('lo-pay-number').textContent = link.getAttribute('data-number');
            amount.focus();
            $('#lo-pay-modal').modal('show');
        });
    });
})();
</script>
@endpush
