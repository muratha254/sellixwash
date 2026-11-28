@extends('layouts.fleet')

@section('title', 'Expenses')

@section('content')
@php
    $filters = request()->except(['tab', 'export']);
@endphp

@include('layouts.partials.page-header', [
    'title' => 'Expenses',
    'subtitle' => 'Record expenses and categories',
    'backUrl' => route('dashboard'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Expenses'],
    ],
])

<ul class="nav nav-tabs" style="margin-bottom:15px;">
    <li class="{{ $tab === 'list' ? 'active' : '' }}"><a href="{{ route('expenses.index', $filters) }}">Expense List</a></li>
    <li class="{{ $tab === 'categories' ? 'active' : '' }}"><a href="{{ route('expenses.index', array_merge($filters, ['tab' => 'categories'])) }}">Expense Category</a></li>
</ul>

@if($tab === 'categories')
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Expense Category</h3>
        </div>
        <div class="box-body">
            @if($canCreate)
                <form method="post" action="{{ route('expenses.categories.store') }}" class="form-inline" style="margin-bottom:15px;">
                    @csrf
                    <div class="form-group">
                        <label class="sr-only" for="ex-cat-name">Category name</label>
                        <input id="ex-cat-name" name="name" class="form-control" required placeholder="Category name">
                    </div>
                    <button class="btn btn-primary" type="submit">Add category</button>
                </form>
                @error('name') <p class="text-danger">{{ $message }}</p> @enderror
            @endif
            <div class="table-responsive">
                <table class="table table-bordered sx-gold-table">
                    <thead><tr><th>Category</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($categories as $item)
                            <tr>
                                <td>{{ $item->name }}</td>
                                <td><span class="label {{ $item->is_active ? 'label-success' : 'label-default' }}">{{ $item->is_active ? 'Active' : 'Inactive' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="2">No categories yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <style>
        .ex-cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
        .ex-card { background: #fff; border: 1px solid #eceff3; border-top: 3px solid #00a65a; border-radius: 8px; padding: 12px 14px; }
        .ex-card.partial { border-top-color: #f39c12; }
        .ex-card.unpaid { border-top-color: #dd4b39; }
        .ex-card span { display: block; color: #6b7280; font-size: 12px; }
        .ex-card strong { font-size: 22px; }
        .ex-card small { display: block; margin-top: 4px; color: #6b7280; }
        .ex-filters { display: flex; flex-wrap: wrap; gap: 10px 12px; align-items: flex-end; margin-bottom: 14px; }
        .ex-field { display: flex; flex-direction: column; min-width: 140px; }
        .ex-field label { margin: 0 0 4px; color: #6b7280; font-size: 11px; font-weight: 700; }
        .ex-field .form-control { height: 34px; }
        .ex-field.search { flex: 1; min-width: 200px; }
        .ex-filter-actions { display: flex; gap: 6px; }
        .ex-list-total { margin: 4px 0 0; color: #444; font-size: 13px; }
        @media (max-width: 800px) { .ex-cards { grid-template-columns: 1fr; } .ex-field, .ex-field.search { min-width: 100%; } }
    </style>
    <div class="ex-cards">
        <div class="ex-card"><span>Amount Paid</span><strong>{{ $currencySymbol }} {{ number_format($paidTotal, 2) }}</strong></div>
        <div class="ex-card partial">
            <span>Partially Paid</span>
            <strong>{{ $currencySymbol }} {{ number_format($partialTotal, 2) }}</strong>
            <small>{{ $currencySymbol }} {{ number_format($partialPaid, 2) }} paid so far</small>
        </div>
        <div class="ex-card unpaid"><span>Unpaid</span><strong>{{ $currencySymbol }} {{ number_format($unpaidTotal, 2) }}</strong></div>
    </div>
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Expense List</h3>
            <p class="ex-list-total">Total: {{ $currencySymbol }} {{ number_format($total, 2) }}</p>
            <div class="box-tools pull-right">
                @if($canCreate)
                    <button type="button" class="btn btn-primary btn-sm" id="ex-open" data-tour="new-expense"><i class="fa fa-plus"></i> Add Expense</button>
                @endif
                <a class="btn btn-success btn-sm" href="{{ route('expenses.index', array_merge(request()->query(), ['export' => 'csv'])) }}"><i class="fa fa-download"></i> CSV</a>
            </div>
        </div>
        <div class="box-body">
            @php
                $hasFilters = $store > 0 || $category > 0 || $from !== '' || $to !== '' || $search !== '' || $sort !== 'desc';
            @endphp
            <form method="get" action="{{ route('expenses.index') }}" class="ex-filters">
                @if($canSwitch)
                    <div class="ex-field">
                        <label for="ex-filter-store">Store</label>
                        <select id="ex-filter-store" name="store" class="form-control">
                            <option value="0">All Stores</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @if($store === (int) $branch->id) selected @endif>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="ex-field">
                    <label for="ex-filter-from">From</label>
                    <input id="ex-filter-from" type="date" name="from" value="{{ $from }}" class="form-control">
                </div>
                <div class="ex-field">
                    <label for="ex-filter-to">To</label>
                    <input id="ex-filter-to" type="date" name="to" value="{{ $to }}" class="form-control">
                </div>
                <div class="ex-field">
                    <label for="ex-filter-category">Category</label>
                    <select id="ex-filter-category" name="category" class="form-control">
                        <option value="0">All Categories</option>
                        @foreach($categories as $item)
                            <option value="{{ $item->id }}" @if($category === (int) $item->id) selected @endif>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="ex-field">
                    <label for="ex-filter-sort">Sort</label>
                    <select id="ex-filter-sort" name="sort" class="form-control">
                        <option value="desc" @if($sort === 'desc') selected @endif>Newest</option>
                        <option value="asc" @if($sort === 'asc') selected @endif>Oldest</option>
                    </select>
                </div>
                <div class="ex-field search">
                    <label for="ex-filter-q">Search</label>
                    <input id="ex-filter-q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Expense or notes">
                </div>
                <div class="ex-filter-actions">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    @if($hasFilters)
                        <a class="btn btn-default" href="{{ route('expenses.index') }}">Clear</a>
                    @endif
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-bordered sx-gold-table" width="100%">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Expense</th>
                            <th>Category</th>
                            <th>Supplier</th>
                            <th>Store</th>
                            <th>Tax</th>
                            <th>Payment Mode</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $row)
                            @php $taxed = $row->vat_type !== \App\Models\Expense::VAT_EXEMPT; @endphp
                            <tr>
                                <td>{{ optional($row->expense_date)->format('d M Y') }}</td>
                                <td>{{ $currencySymbol }} {{ number_format((float) $row->amount, 2) }}</td>
                                <td>{{ $row->description }}</td>
                                <td>{{ optional($row->category)->name ?: '—' }}</td>
                                <td>{{ optional($row->vendor)->name ?: '—' }}</td>
                                <td>{{ optional($row->branch)->name ?: '—' }}</td>
                                <td><span class="label {{ $taxed ? 'label-success' : 'label-warning' }}">{{ $taxed ? 'Yes' : 'No' }}</span></td>
                                <td>{{ $row->payModeLabel() }}</td>
                                <td>
                                    @php
                                        $statusClass = $row->status === \App\Models\Expense::STATUS_PAID
                                            ? 'label-success'
                                            : ($row->status === \App\Models\Expense::STATUS_PARTIAL ? 'label-warning' : 'label-danger');
                                    @endphp
                                    <span class="label {{ $statusClass }}">{{ $row->statusLabel() }}</span>
                                    @if($row->status === \App\Models\Expense::STATUS_PARTIAL)
                                        <div>{{ $currencySymbol }} {{ number_format((float) $row->paid_amount, 2) }} paid</div>
                                    @endif
                                </td>
                                <td>{{ optional($row->user)->name ?: '—' }}</td>
                                <td>
                                    @if($canUpdate)
                                        <a class="btn btn-primary btn-xs" href="{{ route('expenses.edit', $row) }}" title="Edit"><i class="fa fa-pencil"></i></a>
                                    @endif
                                    @if($canDelete)
                                        <form method="post" action="{{ route('expenses.destroy', $row) }}" style="display:inline;" onsubmit="return confirm('Delete this expense?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger btn-xs" type="submit" title="Delete"><i class="fa fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11">No expenses yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($canCreate)
        <style>
            .ex-pop { position: fixed; top: 0; right: 0; bottom: 0; left: 230px; z-index: 10050; background: rgba(17, 24, 39, .45); display: flex; align-items: center; justify-content: center; padding: 24px 16px; overflow: auto; }
            .ex-pop[hidden] { display: none !important; }
            .ex-dialog { width: min(980px, 100%); margin: auto; flex: none; background: #fff; border-radius: 8px; border-top: 3px solid #1565C0; box-shadow: 0 16px 40px rgba(0, 0, 0, .28); padding: 16px 18px 18px; }
            body:has(.fleet-sidebar.collapsed) .ex-pop,
            body:has(.fleet-main.expanded) .ex-pop { left: 0; }
            @media (max-width: 768px) { .ex-pop { left: 0; } }
            .ex-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
            .ex-head h3 { margin: 0; font-size: 18px; color: #333; }
            .ex-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; }
            .ex-grid label { display: block; margin-bottom: 4px; color: #666; font-size: 12px; font-weight: 700; }
            .ex-grid .form-control { width: 100%; }
            .ex-notes { grid-column: span 5; }
            .ex-supplier-row { display: flex; gap: 6px; align-items: center; }
            .ex-supplier-row select { flex: 1; min-width: 0; }
            .ex-supplier-add { width: 34px; height: 34px; padding: 0; flex: none; }
            .ex-paid[hidden] { display: none !important; }
            .ex-supplier-pop { z-index: 10100; }
            .ex-supplier-card { width: min(460px, 100%); background: #fff; border-radius: 8px; border-top: 3px solid #1565C0; box-shadow: 0 16px 40px rgba(0, 0, 0, .28); padding: 16px 18px 18px; }
            .ex-supplier-card h3 { margin: 0; font-size: 18px; }
            .ex-supplier-card label { display: block; margin: 8px 0 4px; color: #666; font-size: 12px; font-weight: 700; }
            .ex-supplier-card .form-control { width: 100%; }
            .ex-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
            @media (max-width: 800px) {
                .ex-grid { grid-template-columns: 1fr 1fr; }
                .ex-notes { grid-column: span 2; }
            }
        </style>
        <div class="ex-pop" id="ex-pop" @if(! $errors->any()) hidden @endif>
            <form class="ex-dialog" method="post" action="{{ route('expenses.store') }}">
                @csrf
                <input type="hidden" name="entry_type" value="direct">
                <div class="ex-head">
                    <h3>Add Expense</h3>
                    <button type="button" class="btn btn-default btn-sm" data-ex-close>Close</button>
                </div>
                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif
                <div class="ex-grid">
                    <div>
                        <label for="ex-purpose">Expense</label>
                        <input id="ex-purpose" name="purpose" class="form-control" value="{{ old('purpose') }}" placeholder="Detergent, transport..." required>
                    </div>
                    <div>
                        <label for="ex-amount">Amount</label>
                        <input id="ex-amount" type="number" name="amount" min="0.01" step="0.01" class="form-control" value="{{ old('amount') }}" data-tour="expense-amount" required>
                    </div>
                    <div>
                        <label for="ex-status">Payment Status</label>
                        <select id="ex-status" name="payment_status" class="form-control">
                            <option value="paid" @if(old('payment_status', 'paid') === 'paid') selected @endif>Paid</option>
                            <option value="partial" @if(old('payment_status') === 'partial') selected @endif>Partial</option>
                            <option value="unpaid" @if(old('payment_status') === 'unpaid') selected @endif>Unpaid</option>
                        </select>
                    </div>
                    <div class="ex-paid" id="ex-paid-wrap" @if(old('payment_status') !== 'partial') hidden @endif>
                        <label for="ex-paid">Amount Paid</label>
                        <input id="ex-paid" type="number" name="paid_amount" min="0.01" step="0.01" class="form-control" value="{{ old('paid_amount') }}" @if(old('payment_status') === 'partial') required @endif>
                    </div>
                    <div>
                        <label for="ex-date">Date</label>
                        <input id="ex-date" type="date" name="expense_date" class="form-control" value="{{ old('expense_date', now()->toDateString()) }}" required>
                    </div>
                    <div>
                        <label for="ex-method">Payment Mode</label>
                        <select id="ex-method" name="paying_account" class="form-control" @if(old('payment_status', 'paid') !== 'unpaid') required @endif>
                            @foreach($methods as $key => $label)
                                <option value="{{ $key }}" @if(old('paying_account', 'cash') === $key) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ex-category">Category</label>
                        <select id="ex-category" name="expense_category_id" class="form-control">
                            <option value="">None</option>
                            @foreach($categories as $item)
                                @if($item->is_active)
                                    <option value="{{ $item->id }}" @if((string) old('expense_category_id') === (string) $item->id) selected @endif>{{ $item->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ex-supplier">Supplier</label>
                        <div class="ex-supplier-row">
                            <select id="ex-supplier" name="vendor_id" class="form-control">
                                <option value="">None</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @if((string) old('vendor_id') === (string) $supplier->id) selected @endif>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            @if(auth()->user()->hasPermission('suppliers.create'))
                                <button type="button" class="btn btn-primary ex-supplier-add" id="ex-new-supplier" title="Add supplier" aria-label="Add supplier"><i class="fa fa-plus"></i></button>
                            @endif
                        </div>
                    </div>
                    <div>
                        <label for="ex-store">Store</label>
                        @if($canSwitch)
                            <select id="ex-store" name="branch_id" class="form-control">
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @if((int) $branch->id === (int) session('current_branch_id')) selected @endif>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input id="ex-store" class="form-control" value="{{ $branchName }}" readonly>
                        @endif
                    </div>
                    <div>
                        <label for="ex-tax">Tax Included?</label>
                        <select id="ex-tax" name="vat_type" class="form-control">
                            <option value="exempt" @if(old('vat_type', 'exempt') === 'exempt') selected @endif>No</option>
                            <option value="inclusive" @if(old('vat_type') === 'inclusive') selected @endif>Yes</option>
                        </select>
                    </div>
                    <div class="ex-notes">
                        <label for="ex-notes">Notes (optional)</label>
                        <textarea id="ex-notes" name="notes" class="form-control" rows="2" placeholder="Notes">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="ex-foot">
                    <button class="btn btn-default" type="button" data-ex-close>Cancel</button>
                    <button class="btn btn-primary" type="submit"><i class="fa fa-plus"></i> Add Expense</button>
                </div>
            </form>
        </div>
        @if(auth()->user()->hasPermission('suppliers.create'))
            <div class="ex-pop ex-supplier-pop" id="ex-supplier-pop" hidden>
                <form class="ex-supplier-card" id="ex-supplier-form">
                    <div class="ex-head">
                        <h3>New Supplier</h3>
                        <button type="button" class="btn btn-default btn-sm" data-supplier-close>Close</button>
                    </div>
                    <p id="ex-supplier-error" class="text-danger" hidden></p>
                    <label for="ex-supplier-name">Supplier Name</label>
                    <input id="ex-supplier-name" name="name" class="form-control" required>
                    <label for="ex-supplier-phone">Phone No.</label>
                    <input id="ex-supplier-phone" name="phone" class="form-control" required>
                    <label for="ex-supplier-email">Email Address</label>
                    <input id="ex-supplier-email" type="email" name="email" class="form-control">
                    <label for="ex-supplier-address">Address</label>
                    <textarea id="ex-supplier-address" name="address" class="form-control" rows="2"></textarea>
                    <div class="ex-foot">
                        <button type="button" class="btn btn-default" data-supplier-close>Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        @endif
        <script>
            (function () {
                var pop = document.getElementById('ex-pop');
                var open = document.getElementById('ex-open');
                if (!pop || !open) return;
                document.body.appendChild(pop);
                var supplierPop = document.getElementById('ex-supplier-pop');
                var supplierOpen = document.getElementById('ex-new-supplier');
                var supplierForm = document.getElementById('ex-supplier-form');
                if (supplierPop && supplierOpen && supplierForm) {
                    document.body.appendChild(supplierPop);
                    supplierOpen.addEventListener('click', function () {
                        supplierPop.hidden = false;
                        document.getElementById('ex-supplier-name').focus();
                    });
                    supplierPop.addEventListener('click', function (event) {
                        if (event.target === supplierPop || event.target.hasAttribute('data-supplier-close')) {
                            supplierPop.hidden = true;
                        }
                    });
                    supplierForm.addEventListener('submit', function (event) {
                        event.preventDefault();
                        var error = document.getElementById('ex-supplier-error');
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
                            var select = document.getElementById('ex-supplier');
                            var option = document.createElement('option');
                            option.value = result.data.id;
                            option.textContent = result.data.name;
                            option.selected = true;
                            select.appendChild(option);
                            supplierForm.reset();
                            supplierPop.hidden = true;
                        }).catch(function () {
                            error.textContent = 'Could not save the supplier.';
                            error.hidden = false;
                        });
                    });
                }
                var status = document.getElementById('ex-status');
                var paidWrap = document.getElementById('ex-paid-wrap');
                var paid = document.getElementById('ex-paid');
                var method = document.getElementById('ex-method');
                function syncStatus() {
                    if (!status) return;
                    var partial = status.value === 'partial';
                    if (paidWrap) paidWrap.hidden = !partial;
                    if (paid) paid.required = partial;
                    if (method) {
                        method.required = status.value !== 'unpaid';
                        method.disabled = status.value === 'unpaid';
                    }
                }
                if (status) {
                    status.addEventListener('change', syncStatus);
                    syncStatus();
                }
                open.addEventListener('click', function () {
                    pop.hidden = false;
                    var expense = document.getElementById('ex-purpose');
                    if (expense) expense.focus();
                });
                pop.addEventListener('click', function (event) {
                    if (event.target === pop || event.target.hasAttribute('data-ex-close')) {
                        pop.hidden = true;
                    }
                });
            })();
        </script>
    @endif
@endif
@endsection
