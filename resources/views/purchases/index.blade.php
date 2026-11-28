@extends('layouts.fleet')

@section('title', 'Purchase List')

@push('css')
<link rel="stylesheet" href="{{ asset('AdminLTE-2/bower_components/datatables.net-bs/css/dataTables.bootstrap.css') }}">
@endpush

@section('content')
@include('layouts.partials.page-header', [
    'title' => 'Purchase List',
    'subtitle' => 'Manage your purchase orders and suppliers',
    'backUrl' => route('dashboard'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Purchase List'],
    ],
])

@include('purchases.partials.section-tabs')

<style>
    .pl-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    .pl-card { background: #fff; border: 1px solid #eceff3; border-top: 3px solid #1565C0; border-radius: 8px; padding: 12px 14px; }
    .pl-card.amount { border-top-color: #00a65a; }
    .pl-card.pending { border-top-color: #f39c12; }
    .pl-card.suppliers { border-top-color: #605ca8; }
    .pl-card span { display: block; color: #6b7280; font-size: 12px; }
    .pl-card strong { font-size: 22px; }
    .pl-pop { position: fixed; inset: 0; z-index: 3000; background: rgba(17, 24, 39, .45); display: flex; align-items: flex-start; justify-content: center; padding: 28px 16px; overflow: auto; }
    .pl-pop[hidden] { display: none !important; }
    .pl-supplier-pop { z-index: 3200; }
    .pl-create-supplier { display: inline-block; margin-top: 6px; padding: 0; border: 0; background: transparent; color: #1565C0; font-weight: 700; }
    .pl-supplier-card { width: min(460px, 100%); background: #fff; border-radius: 10px; padding: 16px 18px 18px; }
    .pl-supplier-card h3 { margin: 0; }
    .pl-supplier-card label { display: block; margin: 8px 0 4px; color: #6b7280; font-size: 12px; }
    .pl-supplier-card input, .pl-supplier-card textarea { width: 100%; border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px; }
    .pl-supplier-card textarea { height: 68px; }
    .pl-supplier-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
    .pl-dialog { width: min(980px, 100%); background: #fff; border-radius: 10px; padding: 16px 18px 18px; }
    .pl-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
    .pl-head h3 { margin: 0; font-size: 18px; }
    .pl-head-actions { display: flex; gap: 8px; }
    .pl-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    .pl-grid label, .pl-bottom label { display: block; font-size: 12px; color: #6b7280; margin-bottom: 4px; }
    .pl-grid input, .pl-grid select, .pl-bottom input, .pl-bottom select, .pl-bottom textarea, .pl-search input { width: 100%; height: 34px; border: 1px solid #e5e7eb; border-radius: 6px; padding: 0 8px; }
    .pl-search { display: flex; gap: 8px; margin: 12px 0; position: relative; }
    .pl-search input { flex: 1; }
    .pl-results { position: absolute; left: 0; right: 110px; top: 36px; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; z-index: 2; max-height: 180px; overflow: auto; }
    .pl-results button { display: block; width: 100%; text-align: left; border: 0; background: #fff; padding: 8px 10px; }
    .pl-results button:hover { background: #f3f4f6; }
    .pl-lines { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    .pl-lines th { font-size: 11px; color: #6b7280; text-align: left; border-bottom: 1px solid #eceff3; padding: 6px; }
    .pl-lines td { padding: 6px; border-bottom: 1px solid #f3f4f6; }
    .pl-lines input { width: 72px; height: 30px; border: 1px solid #e5e7eb; border-radius: 6px; padding: 0 6px; }
    .pl-lines .name { width: auto; }
    .pl-bottom { display: grid; grid-template-columns: 1fr 1fr 220px; gap: 12px; }
    .pl-bottom textarea { height: 68px; padding: 8px; }
    .pl-totals p { display: flex; justify-content: space-between; margin: 4px 0; }
    .pl-remove { border: 0; background: transparent; color: #dd4b39; }
    @media (max-width: 900px) { .pl-cards, .pl-grid, .pl-bottom { grid-template-columns: 1fr; } }
</style>

<div class="pl-cards">
    <div class="pl-card"><span>Total Purchases</span><strong>{{ $purchaseCount }}</strong></div>
    <div class="pl-card amount"><span>Total Amount</span><strong>{{ $currencySymbol }} {{ number_format($purchaseTotal, 2) }}</strong></div>
    <div class="pl-card pending"><span>Pending Payments</span><strong>{{ $currencySymbol }} {{ number_format($pendingPayments, 2) }}</strong></div>
    <div class="pl-card suppliers"><span>Active Suppliers</span><strong>{{ $supplierCount }}</strong></div>
</div>

<div class="sx-box sx-items-card">
    <div class="sx-items-toolbar">
        <h3 class="sx-box-title" style="flex:none;margin:0;">Purchase List</h3>
        <div class="sx-toolbar-actions">
            @if($canCreate)
                <button type="button" class="btn sx-btn-aqua" id="pl-open" data-tour="new-purchase"><i class="fa fa-plus"></i> New Purchase</button>
            @endif
        </div>
    </div>

    <div class="sx-box-body sx-items-body">
        <div class="sx-dt-row">
            <div id="po-length"></div>
            <div class="sx-export-btns" id="po-export">
                <button type="button" class="btn" data-export="copy">Copy</button>
                <button type="button" class="btn" data-export="excel">Excel</button>
                <button type="button" class="btn" data-export="pdf">PDF</button>
                <button type="button" class="btn" data-export="print">Print</button>
                <button type="button" class="btn" data-export="csv">CSV</button>
                <div class="btn-group">
                    <button type="button" class="btn dropdown-toggle" data-toggle="dropdown">Columns <span class="caret"></span></button>
                    <ul class="dropdown-menu dropdown-menu-right sx-colvis" id="po-colvis"></ul>
                </div>
            </div>
            <div id="po-search"></div>
        </div>

        <div class="table-responsive">
            <table id="po-table" class="table table-bordered sx-gold-table" width="100%">
                <thead>
                    <tr>
                        <th class="sx-no-export sx-check-col"><input type="checkbox" id="po-check-all"></th>
                        <th class="sx-no-export">#</th>
                        <th>Date</th>
                        <th>Invoice No</th>
                        <th>Reference</th>
                        <th>Supplier Name</th>
                        <th>Items</th>
                        <th>Total Amt</th>
                        <th>W/Tax</th>
                        <th>Paid Amt</th>
                        <th>Balance</th>
                        <th>Pay Status</th>
                        <th>Status</th>
                        <th>Created by</th>
                        <th class="sx-no-export">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchases as $purchase)
                        @php
                            $status = $purchase->paymentStatus();
                            $statusClass = [
                                'paid' => 'sx-pay-paid',
                                'partial' => 'sx-pay-partial',
                                'unpaid' => 'sx-pay-unpaid',
                            ][$status];
                            $orderStatus = (string) $purchase->status;
                            $orderStatusClass = [
                                'pending' => 'sx-po-status-pending',
                                'ordered' => 'sx-po-status-ordered',
                                'received' => 'sx-po-status-received',
                                'cancelled' => 'sx-po-status-cancelled',
                            ][$orderStatus] ?? 'sx-po-status-pending';
                            $isReceived = $orderStatus === 'received';
                        @endphp
                        <tr>
                            <td class="sx-check-col"><input type="checkbox" class="po-row-check" value="{{ $purchase->id }}"></td>
                            <td class="sx-row-num"></td>
                            <td data-order="{{ optional($purchase->order_date)->format('Y-m-d') }}">{{ optional($purchase->order_date)->format('d-m-Y') }}</td>
                            <td>{{ $purchase->number }}</td>
                            <td>{{ $purchase->reference_no ?: '' }}</td>
                            <td>{{ optional($purchase->supplier)->name }}</td>
                            <td>
                                @php
                                    $itemLabels = $purchase->items->map(function ($item) {
                                        $name = $item->description ?: optional($item->product)->name ?: 'Item';
                                        $qty = (float) $item->quantity;
                                        $qtyLabel = fmod($qty, 1.0) === 0.0
                                            ? (string) (int) $qty
                                            : rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.');

                                        return $name . ' × ' . $qtyLabel;
                                    })->filter()->values();
                                @endphp
                                @if($itemLabels->isEmpty())
                                    <span class="text-muted">—</span>
                                @else
                                    <div class="sx-po-items-cell" title="{{ $itemLabels->implode(', ') }}">
                                        {{ $itemLabels->take(3)->implode(', ') }}
                                        @if($itemLabels->count() > 3)
                                            <span class="sx-po-items-more">+{{ $itemLabels->count() - 3 }} more</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td data-order="{{ $purchase->total }}">{{ number_format((float) $purchase->total, 2) }}</td>
                            <td data-order="{{ $purchase->tax_amount }}">{{ number_format((float) $purchase->tax_amount, 2) }}</td>
                            <td data-order="{{ $purchase->paid_amount }}">{{ number_format((float) $purchase->paid_amount, 2) }}</td>
                            <td data-order="{{ $purchase->balance() }}">{{ number_format($purchase->balance(), 2) }}</td>
                            <td><span class="sx-pay-badge {{ $statusClass }}">{{ $purchase->paymentStatusLabel() }}</span></td>
                            <td data-order="{{ $orderStatus }}">
                                @if(!empty($canUpdate))
                                    <select class="sx-po-status-select {{ $orderStatusClass }}"
                                        data-url="{{ route('purchases.status.update', $purchase) }}"
                                        data-number="{{ $purchase->number }}"
                                        data-status="{{ $orderStatus }}"
                                        data-received="{{ $isReceived ? '1' : '0' }}"
                                        @if($isReceived) disabled @endif
                                        title="{{ $isReceived ? 'Received orders cannot be reversed' : 'Change order status' }}">
                                        @foreach($purchaseStatuses as $value => $label)
                                            <option value="{{ $value }}" @if($orderStatus === (string) $value) selected @endif>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <span class="sx-pay-badge {{ $orderStatusClass }}">{{ $purchase->orderStatusLabel() }}</span>
                                @endif
                            </td>
                            <td>{{ optional($purchase->user)->name ?: '-' }}</td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        Action <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right sx-action-menu">
                                        <li>
                                            <a href="{{ route('purchases.show', $purchase) }}"><i class="fa fa-eye"></i> View purchase</a>
                                        </li>
                                        @if(!empty($canUpdate) && $purchase->isEditable())
                                            <li>
                                                <a href="{{ route('purchases.edit', $purchase) }}">
                                                    <i class="fa fa-pencil"></i> Edit Purchase Order
                                                </a>
                                            </li>
                                        @endif
                                        <li>
                                            <a href="#" class="sx-view-payments" data-url="{{ route('purchases.payments', $purchase) }}">
                                                <i class="fa fa-list-alt"></i> View Payments
                                            </a>
                                        </li>
                                        @if(!empty($canUpdate))
                                            <li>
                                                <a href="#" class="sx-open-status"
                                                    data-url="{{ route('purchases.status.update', $purchase) }}"
                                                    data-number="{{ $purchase->number }}"
                                                    data-status="{{ $purchase->status }}"
                                                    data-received="{{ $purchase->status === 'received' ? '1' : '0' }}">
                                                    <i class="fa fa-refresh"></i> Change Status
                                                </a>
                                            </li>
                                        @endif
                                        <li>
                                            <a href="#" class="sx-open-return" data-url="{{ route('purchases.returns.returnable', $purchase) }}">
                                                <i class="fa fa-refresh"></i> Purchase Return
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#" class="sx-open-payment"
                                                data-url="{{ route('purchases.payments.store', $purchase) }}"
                                                data-number="{{ $purchase->number }}"
                                                data-total="{{ number_format((float) $purchase->total, 2) }}"
                                                data-paid="{{ number_format((float) $purchase->paid_amount, 2) }}"
                                                data-balance="{{ number_format($purchase->balance(), 2) }}"
                                                data-balance-raw="{{ number_format($purchase->balance(), 2, '.', '') }}">
                                                <i class="fa fa-money"></i> Add Payment
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('purchases.print', ['purchase' => $purchase, 'mode' => 'po']) }}" target="_blank">
                                                <i class="fa fa-file-text-o"></i> Purchase Order
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('purchases.print', ['purchase' => $purchase, 'mode' => 'noprice']) }}" target="_blank">
                                                <i class="fa fa-file-o"></i> Purchase Order (No Price)
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('purchases.print', ['purchase' => $purchase, 'mode' => 'thermal']) }}" target="_blank">
                                                <i class="fa fa-print"></i> Thermal Printable
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-po-payments-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content sx-conversion-modal">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-money"></i> View Payments</h4>
            </div>
            <div class="modal-body">
                <div class="sx-po-pay-meta">
                    <div><span>Invoice</span> <strong id="sx-po-pay-number">-</strong></div>
                    <div><span>Supplier</span> <strong id="sx-po-pay-supplier">-</strong></div>
                    <div><span>Total</span> <strong id="sx-po-pay-total">0.00</strong></div>
                    <div><span>Paid</span> <strong id="sx-po-pay-paid">0.00</strong></div>
                    <div><span>Balance</span> <strong id="sx-po-pay-balance">0.00</strong></div>
                    <div><span>Status</span> <strong id="sx-po-pay-status">-</strong></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered sx-gold-table" width="100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Payment No</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Reference</th>
                                <th>Amount</th>
                                <th>Received by</th>
                            </tr>
                        </thead>
                        <tbody id="sx-po-pay-rows">
                            <tr><td colspan="7">No payments found.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="sx-form-actions">
                    <button type="button" class="btn btn-warning" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-change-status-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content sx-conversion-modal">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Change Order Status</h4>
            </div>
            <div class="modal-body">
                <form method="post" action="#" id="sx-list-status-form">
                    @csrf
                    @method('PUT')
                    <p class="sx-po-modal-invoice">Invoice: <strong id="sx-list-status-number">-</strong></p>
                    <div class="form-group">
                        <label class="sx-req">Status*</label>
                        <select name="status" id="sx-list-status" class="form-control" required>
                            @foreach($purchaseStatuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="help-block" id="sx-list-status-help"></p>
                    <div class="sx-form-actions">
                        <button type="submit" class="btn btn-success" id="sx-list-status-submit">Submit</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-add-payment-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content sx-conversion-modal">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Complete Supplier Payment</h4>
            </div>
            <div class="modal-body">
                <div class="sx-po-pay-meta">
                    <div><span>Invoice</span> <strong id="sx-list-pay-number">-</strong></div>
                    <div><span>Total</span> <strong id="sx-list-pay-total">0.00</strong></div>
                    <div><span>Paid</span> <strong id="sx-list-pay-paid">0.00</strong></div>
                    <div><span>Balance</span> <strong id="sx-list-pay-balance">0.00</strong></div>
                </div>
                <form method="post" action="#" id="sx-list-payment-form">
                    @csrf
                    <div class="form-group">
                        <label class="sx-req">Amount*</label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="sx-list-pay-amount" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="sx-req">Payment Type*</label>
                        <select name="method" class="form-control" required>
                            <option value="">-Select-</option>
                            @foreach($paymentMethods as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Voucher No</label>
                        <input type="text" name="reference" class="form-control" placeholder="Voucher No">
                    </div>
                    <div class="form-group">
                        <label>Payment Date*</label>
                        <input type="date" name="paid_at" class="form-control" required value="{{ now()->toDateString() }}">
                    </div>
                    <div class="form-group">
                        <label>Payment Note</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="sx-form-actions">
                        <button type="submit" class="btn btn-success">Submit</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-return-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content sx-conversion-modal">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Purchase Return</h4>
            </div>
            <div class="modal-body">
                <form method="post" action="#" id="sx-return-form">
                    @csrf
                    <p class="sx-po-modal-invoice">Invoice: <strong id="sx-return-number">-</strong> &nbsp; Supplier: <strong id="sx-return-supplier">-</strong></p>
                    <div class="form-group">
                        <label class="sx-req">Return Date*</label>
                        <input type="date" name="return_date" class="form-control" required value="{{ now()->toDateString() }}">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered sx-gold-table" width="100%">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Received</th>
                                    <th>Already returned</th>
                                    <th>Available</th>
                                    <th>Return Qty</th>
                                </tr>
                            </thead>
                            <tbody id="sx-return-rows">
                                <tr><td colspan="5">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="form-group">
                        <label>Note</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="sx-form-actions">
                        <button type="submit" class="btn btn-success">Submit</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if($canCreate)
<div class="pl-pop" id="pl-pop" @if(! $errors->any()) hidden @endif>
    <form class="pl-dialog" id="pl-form" method="post" action="{{ route('purchases.store') }}">
        @csrf
        <input type="hidden" name="status" value="received">
        <div class="pl-head">
            <h3>New Purchase</h3>
            <div class="pl-head-actions">
                <button type="submit" class="btn btn-primary">Save</button>
                <button type="button" class="btn btn-default" data-pl-close>Close</button>
            </div>
        </div>
        @if($errors->any())
            <p style="color:#dd4b39;">{{ $errors->first() }}</p>
        @endif
        <div class="pl-grid">
            <div>
                <label>Store</label>
                <input type="text" value="{{ $branchName }}" readonly>
            </div>
            <div>
                <label for="pl-supplier">Supplier</label>
                <select id="pl-supplier" name="supplier_id" required>
                    <option value="">Supplier</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @if((string) old('supplier_id') === (string) $supplier->id) selected @endif>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                @if(auth()->user()->hasPermission('suppliers.create'))
                    <button type="button" class="pl-create-supplier" id="pl-new-supplier">Create supplier</button>
                @endif
            </div>
            <div>
                <label for="pl-invoice">Invoice Number</label>
                <input id="pl-invoice" name="reference_no" value="{{ old('reference_no') }}" placeholder="Invoice number">
            </div>
            <div>
                <label for="pl-date">Date</label>
                <input id="pl-date" type="date" name="order_date" value="{{ old('order_date', now()->toDateString()) }}" required>
            </div>
        </div>
        <div class="pl-search">
            <input id="pl-find" type="text" placeholder="Search Product" autocomplete="off">
            <button type="button" class="btn btn-default" id="pl-add">+ Add Item</button>
            <div class="pl-results" id="pl-results" hidden></div>
        </div>
        <table class="pl-lines">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Qty</th>
                    <th>Rate</th>
                    <th>Discount %</th>
                    <th>Tax %</th>
                    <th>Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="pl-rows"></tbody>
        </table>
        <div class="pl-bottom">
            <div>
                <label for="pl-paid">Paid Amount</label>
                <input id="pl-paid" type="number" name="payment_amount" min="0" step="0.01" value="{{ old('payment_amount', '0') }}" placeholder="0">
                <label for="pl-notes" style="margin-top:8px;">Notes / Remarks</label>
                <textarea id="pl-notes" name="notes" placeholder="Enter note">{{ old('notes') }}</textarea>
            </div>
            <div>
                <label for="pl-method">Payment Method</label>
                <select id="pl-method" name="payment_method">
                    <option value="">Choose payment method</option>
                    @foreach($paymentMethods as $key => $label)
                        <option value="{{ $key }}" @if(old('payment_method') === $key) selected @endif>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="pl-pay-notes" style="margin-top:8px;">Payment Remarks</label>
                <textarea id="pl-pay-notes" name="payment_notes" placeholder="Enter payment remarks">{{ old('payment_notes') }}</textarea>
            </div>
            <div class="pl-totals">
                <p><span>Sub Total</span> <b id="pl-sub">0.00</b></p>
                <p><span>Discount</span> <b id="pl-disc">0.00</b></p>
                <p><span>Taxable Amount</span> <b id="pl-taxable">0.00</b></p>
                <p><span>Tax Amount</span> <b id="pl-tax">0.00</b></p>
                <p><span>Gross Total</span> <b id="pl-gross">0.00</b></p>
            </div>
        </div>
    </form>
</div>
@if(auth()->user()->hasPermission('suppliers.create'))
<div class="pl-pop pl-supplier-pop" id="pl-supplier-pop" hidden>
    <form class="pl-supplier-card" id="pl-supplier-form">
        @csrf
        <div class="pl-supplier-head">
            <h3>New Supplier</h3>
            <div>
                <button type="submit" class="btn btn-primary">Save</button>
                <button type="button" class="btn btn-default" data-supplier-close>Close</button>
            </div>
        </div>
        <p id="pl-supplier-error" style="color:#dd4b39;" hidden></p>
        <label for="pl-supplier-name">Supplier Name</label>
        <input id="pl-supplier-name" name="name" required>
        <label for="pl-supplier-phone">Phone No.</label>
        <input id="pl-supplier-phone" name="phone" required>
        <label for="pl-supplier-email">Email Address</label>
        <input id="pl-supplier-email" type="email" name="email">
        <label for="pl-supplier-address">Address</label>
        <textarea id="pl-supplier-address" name="address"></textarea>
        <label for="pl-supplier-opening">Opening Balance</label>
        <input id="pl-supplier-opening" type="number" step="0.01" name="opening_balance" value="0">
    </form>
</div>
@endif
<script>
(function () {
    var pop = document.getElementById('pl-pop');
    var open = document.getElementById('pl-open');
    var form = document.getElementById('pl-form');
    var rowsEl = document.getElementById('pl-rows');
    var find = document.getElementById('pl-find');
    var results = document.getElementById('pl-results');
    if (!pop || !form || !rowsEl) return;
    document.body.appendChild(pop);
    var supplierPop = document.getElementById('pl-supplier-pop');
    var supplierOpen = document.getElementById('pl-new-supplier');
    var supplierForm = document.getElementById('pl-supplier-form');
    if (supplierPop && supplierOpen && supplierForm) {
        document.body.appendChild(supplierPop);
        supplierOpen.addEventListener('click', function () {
            supplierPop.hidden = false;
            document.getElementById('pl-supplier-name').focus();
        });
        supplierPop.addEventListener('click', function (event) {
            if (event.target === supplierPop || event.target.hasAttribute('data-supplier-close')) {
                supplierPop.hidden = true;
            }
        });
        supplierForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var error = document.getElementById('pl-supplier-error');
            error.hidden = true;
            var token = document.querySelector('meta[name="csrf-token"]');
            fetch(@json(route('suppliers.store')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token ? token.content : ''
                },
                body: new FormData(supplierForm)
            }).then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            }).then(function (result) {
                if (!result.ok) {
                    var message = 'Could not save the supplier.';
                    if (result.data && result.data.errors) {
                        message = Object.values(result.data.errors)[0][0];
                    } else if (result.data && result.data.message) {
                        message = result.data.message;
                    }
                    error.textContent = message;
                    error.hidden = false;
                    return;
                }
                var select = document.getElementById('pl-supplier');
                var option = document.createElement('option');
                option.value = result.data.id;
                option.textContent = result.data.name;
                option.selected = true;
                select.appendChild(option);
                supplierForm.reset();
                document.getElementById('pl-supplier-opening').value = '0';
                supplierPop.hidden = true;
            }).catch(function () {
                error.textContent = 'Could not save the supplier.';
                error.hidden = false;
            });
        });
    }
    var lines = @json($oldLines);
    var seeCost = @json((bool) $canSeeCost);
    var money = @json($currencySymbol);
    var timer = null;

    function show() { pop.hidden = false; }
    function hide() { pop.hidden = true; }
    if (open) open.addEventListener('click', show);
    pop.addEventListener('click', function (event) {
        if (event.target === pop || event.target.hasAttribute('data-pl-close')) hide();
    });

    function lineTotal(line) {
        var base = line.quantity * line.rate;
        var discount = base * (line.discount / 100);
        var taxable = base - discount;
        var tax = taxable * (line.tax / 100);
        return { base: base, discount: discount, taxable: taxable, tax: tax, total: taxable + tax };
    }

    function paint() {
        rowsEl.innerHTML = '';
        var sub = 0, disc = 0, taxable = 0, tax = 0, gross = 0;
        lines.forEach(function (line, index) {
            var parts = lineTotal(line);
            sub += parts.base;
            disc += parts.discount;
            taxable += parts.taxable;
            tax += parts.tax;
            gross += parts.total;
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td>' + (index + 1) + '</td>' +
                '<td class="name">' + line.name +
                    '<input type="hidden" name="items[' + index + '][product_id]" value="' + line.id + '">' +
                '</td>' +
                '<td><input type="number" min="0.001" step="0.001" name="items[' + index + '][quantity]" value="' + line.quantity + '" data-field="quantity" data-index="' + index + '"></td>' +
                '<td><input type="number" min="0" step="0.01" name="items[' + index + '][unit_cost]" value="' + line.rate + '" data-field="rate" data-index="' + index + '"' + (seeCost ? '' : ' readonly') + '></td>' +
                '<td><input type="number" min="0" step="0.01" name="items[' + index + '][discount_percent]" value="' + line.discount + '" data-field="discount" data-index="' + index + '"></td>' +
                '<td><input type="number" min="0" step="0.01" name="items[' + index + '][tax_rate]" value="' + line.tax + '" data-field="tax" data-index="' + index + '"></td>' +
                '<td>' + money + ' ' + parts.total.toFixed(2) + '</td>' +
                '<td><button type="button" class="pl-remove" data-remove="' + index + '">&times;</button></td>';
            rowsEl.appendChild(tr);
        });
        if (!lines.length) {
            rowsEl.innerHTML = '<tr><td colspan="8">Search for a product, then add it.</td></tr>';
        }
        document.getElementById('pl-sub').textContent = sub.toFixed(2);
        document.getElementById('pl-disc').textContent = disc.toFixed(2);
        document.getElementById('pl-taxable').textContent = taxable.toFixed(2);
        document.getElementById('pl-tax').textContent = tax.toFixed(2);
        document.getElementById('pl-gross').textContent = gross.toFixed(2);
        form.dataset.gross = String(gross);
    }

    function addProduct(product) {
        var existing = lines.filter(function (line) { return line.id === product.id; })[0];
        if (existing) {
            existing.quantity = Math.round((existing.quantity + 1) * 1000) / 1000;
        } else {
            lines.push({
                id: product.id,
                name: product.name,
                quantity: 1,
                rate: parseFloat(product.purchase_price || product.rate || 0) || 0,
                discount: 0,
                tax: parseFloat(product.tax_rate || 0) || 0
            });
        }
        find.value = '';
        results.hidden = true;
        paint();
    }

    rowsEl.addEventListener('input', function (event) {
        var field = event.target.getAttribute('data-field');
        if (!field) return;
        var line = lines[parseInt(event.target.getAttribute('data-index'), 10)];
        var value = parseFloat(event.target.value);
        if (isNaN(value) || value < 0) value = 0;
        if (field === 'quantity' && value <= 0) value = 0.001;
        line[field] = value;
        paint();
    });
    rowsEl.addEventListener('click', function (event) {
        var index = event.target.getAttribute('data-remove');
        if (index === null) return;
        lines.splice(parseInt(index, 10), 1);
        paint();
    });

    document.getElementById('pl-add').addEventListener('click', function () {
        var first = results.querySelector('button');
        if (first) first.click();
        else find.focus();
    });

    find.addEventListener('input', function () {
        clearTimeout(timer);
        var q = find.value.trim();
        if (q.length < 1) { results.hidden = true; return; }
        timer = setTimeout(function () {
            fetch(@json($searchUrl) + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                .then(function (response) { return response.json(); })
                .then(function (items) {
                    results.innerHTML = '';
                    (items || []).forEach(function (item) {
                        var button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = item.name;
                        button.addEventListener('click', function () { addProduct(item); });
                        results.appendChild(button);
                    });
                    results.hidden = !items || !items.length;
                });
        }, 200);
    });

    form.addEventListener('submit', function (event) {
        var gross = parseFloat(form.dataset.gross || '0');
        var paid = parseFloat(document.getElementById('pl-paid').value || '0');
        if (!lines.length) {
            event.preventDefault();
            alert('Add an item first.');
            return;
        }
        if (paid - gross > 0.009) {
            event.preventDefault();
            alert('Paid amount cannot be more than the gross total. Enter the amount received, including a part payment.');
        }
    });

    paint();
    if (!pop.hidden) show();
})();
</script>
@endif
@endsection

@push('scripts')
<script src="{{ asset('AdminLTE-2/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('AdminLTE-2/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
<script>
(function ($) {
    var table = $('#po-table').DataTable({
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [[2, 'desc']],
        autoWidth: false,
        columnDefs: [
            { targets: [0, 1, 14], orderable: false, searchable: false }
        ],
        language: {
            lengthMenu: 'Show _MENU_ entries',
            search: 'Search:',
            zeroRecords: 'No matching purchases found',
            emptyTable: 'No data available in table',
            info: 'Showing _START_ to _END_ of _TOTAL_ entries',
            infoEmpty: 'Showing 0 to 0 of 0 entries',
            paginate: { previous: 'Previous', next: 'Next' }
        },
        initComplete: function () {
            var wrap = $(this.api().table().container());
            wrap.find('.dataTables_length').appendTo('#po-length');
            wrap.find('.dataTables_filter').appendTo('#po-search');
        },
        drawCallback: function () {
            var api = this.api();
            var start = api.page.info().start;
            api.column(1, { page: 'current' }).nodes().each(function (cell, i) {
                cell.innerHTML = start + i + 1;
            });
        }
    });

    table.columns().every(function () {
        var header = $(this.header());
        if (header.hasClass('sx-check-col')) {
            return;
        }
        var title = header.clone().children().remove().end().text().trim();
        if (!title || title === '#') {
            return;
        }
        $('#po-colvis').append(
            '<li><label><input type="checkbox" data-col="' + this.index() + '" checked> ' + $('<div>').text(title).html() + '</label></li>'
        );
    });

    $('#po-colvis').on('click', function (e) {
        e.stopPropagation();
    });
    $('#po-colvis').on('change', 'input', function () {
        table.column($(this).data('col')).visible(this.checked);
    });

    $('#po-check-all').on('change', function () {
        $('.po-row-check').prop('checked', this.checked);
    });


    function exportRows() {
        var headers = [];
        var skip = {};
        table.columns().every(function () {
            var header = $(this.header());
            if (!this.visible() || header.hasClass('sx-no-export')) {
                skip[this.index()] = true;
                return;
            }
            headers.push(header.clone().children().remove().end().text().trim());
        });
        var rows = [];
        table.rows({ search: 'applied' }).every(function () {
            var row = [];
            $(this.node()).find('td').each(function (i) {
                if (skip[i]) return;
                row.push($(this).text().replace(/\s+/g, ' ').trim());
            });
            rows.push(row);
        });
        return { headers: headers, rows: rows };
    }

    function toCsv(data) {
        function cell(v) {
            v = String(v == null ? '' : v);
            if (/[",\n]/.test(v)) v = '"' + v.replace(/"/g, '""') + '"';
            return v;
        }
        return [data.headers].concat(data.rows).map(function (r) {
            return r.map(cell).join(',');
        }).join('\n');
    }

    function download(filename, content, mime) {
        var blob = new Blob([content], { type: mime });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = filename;
        a.click();
        URL.revokeObjectURL(a.href);
    }

    function printTable(data, title) {
        var html = '<html><head><title>' + title + '</title>';
        html += '<style>body{font-family:sans-serif;font-size:13px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:6px 8px;text-align:left}th{background:#1565C0;color:#fff}</style></head><body>';
        html += '<h3>' + title + '</h3><table><thead><tr>';
        data.headers.forEach(function (h) { html += '<th>' + h + '</th>'; });
        html += '</tr></thead><tbody>';
        data.rows.forEach(function (r) {
            html += '<tr>' + r.map(function (c) { return '<td>' + c + '</td>'; }).join('') + '</tr>';
        });
        html += '</tbody></table></body></html>';
        var w = window.open('', '_blank');
        w.document.write(html);
        w.document.close();
        w.focus();
        w.print();
    }

    $('#po-export').on('click', '[data-export]', function () {
        var type = $(this).data('export');
        var data = exportRows();
        if (type === 'copy') {
            var text = [data.headers.join('\t')].concat(data.rows.map(function (r) { return r.join('\t'); })).join('\n');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
            }
            return;
        }
        if (type === 'csv') {
            download('purchase-list.csv', '\ufeff' + toCsv(data), 'text/csv;charset=utf-8');
            return;
        }
        if (type === 'excel') {
            download('purchase-list.xls', '\ufeff' + toCsv(data), 'application/vnd.ms-excel');
            return;
        }
        if (type === 'print' || type === 'pdf') {
            printTable(data, 'Purchase List');
        }
    });

    $(document).on('click', '.sx-view-payments', function (e) {
        e.preventDefault();
        var url = $(this).data('url');
        $('#sx-po-pay-rows').html('<tr><td colspan="7">Loading...</td></tr>');
        $('#sx-po-payments-modal').modal('show');
        $.ajax({
            url: url,
            headers: { 'Accept': 'application/json' }
        }).done(function (data) {
            $('#sx-po-pay-number').text(data.number || '-');
            $('#sx-po-pay-supplier').text(data.supplier || '-');
            $('#sx-po-pay-total').text(data.total || '0.00');
            $('#sx-po-pay-paid').text(data.paid || '0.00');
            $('#sx-po-pay-balance').text(data.balance || '0.00');
            $('#sx-po-pay-status').text(data.status || '-');
            if (!data.payments || !data.payments.length) {
                $('#sx-po-pay-rows').html('<tr><td colspan="7">No payments found.</td></tr>');
                return;
            }
            var html = '';
            data.payments.forEach(function (row, i) {
                html += '<tr><td>' + (i + 1) + '</td><td>' + row.number + '</td><td>' + row.date + '</td><td>' + row.method + '</td><td>' + row.reference + '</td><td>' + row.amount + '</td><td>' + row.user + '</td></tr>';
            });
            $('#sx-po-pay-rows').html(html);
        }).fail(function () {
            $('#sx-po-pay-rows').html('<tr><td colspan="7">Could not load payments.</td></tr>');
        });
    });

    function openStatusModal($el, selected) {
        var received = $el.data('received') === 1 || $el.data('received') === '1';
        var current = $el.data('status');
        $('#sx-list-status-form').attr('action', $el.data('url'));
        $('#sx-list-status-number').text($el.data('number') || '-');
        $('#sx-list-status').val(selected || current);
        $('#sx-list-status-submit').prop('disabled', received);
        $('#sx-list-status-help').text(received
            ? 'This purchase is already received. Status cannot be reversed.'
            : 'Setting status to Received will add stock and create a Goods Received Note.');
        $('#sx-change-status-modal').modal('show');
    }

    $(document).on('click', '.sx-open-status', function (e) {
        e.preventDefault();
        openStatusModal($(this));
    });

    $(document).on('change', '.sx-po-status-select', function () {
        var $el = $(this);
        var next = $el.val();
        var current = String($el.data('status') || '');
        if ($el.data('received') === 1 || $el.data('received') === '1' || next === current) {
            $el.val(current);
            return;
        }
        if (next === 'received') {
            openStatusModal($el, next);
            $el.val(current);
            return;
        }
        $('#sx-list-status-form').attr('action', $el.data('url'));
        $('#sx-list-status').val(next);
        $('#sx-list-status-form').submit();
    });

    $(document).on('click', '.sx-open-payment', function (e) {
        e.preventDefault();
        var balance = parseFloat($(this).data('balance-raw') || '0');
        if (!(balance > 0)) {
            if (window.Swal) {
                Swal.fire({ icon: 'info', title: 'Already paid', text: 'This purchase has no remaining balance.' });
            } else {
                alert('This purchase has no remaining balance.');
            }
            return;
        }
        $('#sx-list-payment-form')[0].reset();
        $('#sx-list-payment-form').attr('action', $(this).data('url'));
        $('#sx-list-pay-number').text($(this).data('number') || '-');
        $('#sx-list-pay-total').text('Ksh ' + ($(this).data('total') || '0.00'));
        $('#sx-list-pay-paid').text('Ksh ' + ($(this).data('paid') || '0.00'));
        $('#sx-list-pay-balance').text('Ksh ' + ($(this).data('balance') || '0.00'));
        $('#sx-list-pay-amount').attr('max', balance.toFixed(2)).val(balance.toFixed(2));
        $('#sx-list-payment-form').find('[name="paid_at"]').val('{{ now()->toDateString() }}');
        $('#sx-add-payment-modal').modal('show');
    });

    $(document).on('click', '.sx-open-return', function (e) {
        e.preventDefault();
        var url = $(this).data('url');
        $('#sx-return-rows').html('<tr><td colspan="5">Loading...</td></tr>');
        $('#sx-return-form').attr('action', '#');
        $('#sx-return-modal').modal('show');
        $.ajax({
            url: url,
            headers: { 'Accept': 'application/json' }
        }).done(function (data) {
            $('#sx-return-number').text(data.number || '-');
            $('#sx-return-supplier').text(data.supplier || '-');
            $('#sx-return-form').attr('action', data.store_url || '#');
            if (!data.items || !data.items.length) {
                $('#sx-return-rows').html('<tr><td colspan="5">No returnable items. Receive the purchase first, or all items are already returned.</td></tr>');
                return;
            }
            var html = '';
            data.items.forEach(function (row, i) {
                html += '<tr>';
                html += '<td>' + $('<div>').text(row.name).html() + '<input type="hidden" name="items[' + i + '][product_id]" value="' + row.product_id + '"></td>';
                html += '<td>' + row.received + '</td>';
                html += '<td>' + row.returned + '</td>';
                html += '<td>' + row.available + '</td>';
                html += '<td><input type="number" step="0.0001" min="0" max="' + row.available + '" name="items[' + i + '][quantity]" class="form-control" placeholder="0"></td>';
                html += '</tr>';
            });
            $('#sx-return-rows').html(html);
        }).fail(function () {
            $('#sx-return-rows').html('<tr><td colspan="5">Could not load returnable items.</td></tr>');
        });
    });
})(jQuery);
</script>
@endpush
