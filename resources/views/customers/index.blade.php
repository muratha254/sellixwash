@extends('layouts.fleet')

@section('title', 'Customer Management')

@php
    $storeUrl = route('customers.master.store');
    $formAction = old('_form_action', $storeUrl);
    $editing = $errors->any() && $formAction !== $storeUrl;
@endphp

@push('css')
<style>
    .cm-page { margin: -18px; padding: 22px 26px 40px; background: #f3f4f6; min-height: calc(100vh - 64px); }
    .cm-title { margin: 0; font-size: 28px; font-weight: 700; color: #1f2430; }
    .cm-sub { margin: 2px 0 16px; color: #8b93a7; font-size: 14px; }
    .cm-card { background: #fff; border-radius: 16px; box-shadow: 0 8px 24px rgba(31, 36, 48, .06); padding: 18px 18px 8px; }
    .cm-bar { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
    .cm-count { font-size: 18px; font-weight: 700; color: #2a3142; white-space: nowrap; }
    .cm-search { flex: 1; position: relative; }
    .cm-search i { position: absolute; left: 12px; top: 11px; color: #9aa3b5; }
    .cm-search input {
        width: 100%; height: 40px; border: 1px solid #e6e8ee; border-radius: 10px;
        padding: 0 12px 0 34px; background: #f7f8fb; outline: none;
    }
    .cm-add {
        border: 0; background: #1565C0; color: #fff; height: 40px; padding: 0 16px;
        border-radius: 10px; font-weight: 700; white-space: nowrap;
    }
    .cm-add:hover { background: #0D47A1; color: #fff; }
    .cm-table { width: 100%; border-collapse: collapse; }
    .cm-table th {
        background: #1565C0; color: #fff; font-size: 12px; font-weight: 700;
        letter-spacing: .04em; text-align: left; padding: 12px 14px;
    }
    .cm-table th:first-child { border-radius: 8px 0 0 0; }
    .cm-table th:last-child { border-radius: 0 8px 0 0; text-align: right; }
    .cm-table td { padding: 12px 14px; border-bottom: 1px solid #f0f2f5; color: #3a4150; font-size: 13px; vertical-align: middle; }
    .cm-table tr:hover td { background: #E3F2FD; }
    .cm-code { color: #1565C0; font-weight: 700; }
    .cm-code a, .cm-name a { color: #1565C0; }
    .cm-code a:hover, .cm-name a:hover { color: #0D47A1; text-decoration: underline; }
    .cm-name { font-weight: 700; letter-spacing: .02em; text-transform: uppercase; color: #1565C0; }
    .cm-actions { text-align: right; white-space: nowrap; }
    .cm-actions form { display: inline; }
    .cm-view {
        display: inline-block; height: 30px; line-height: 20px; padding: 4px 10px;
        border-radius: 8px; background: #1565C0; border-color: #0D47A1; color: #fff;
        font-size: 12px; font-weight: 700; vertical-align: middle;
    }
    .cm-view, .cm-view:hover, .cm-view:focus { color: #fff; text-decoration: none; }
    .cm-view .fa { margin-right: 4px; color: #fff; }
    .cm-view:hover, .cm-view:focus { background: #0D47A1; }
    .cm-edit, .cm-del {
        width: 30px; height: 30px; border: 0; border-radius: 8px; color: #fff; margin-left: 6px;
    }
    .cm-edit { background: #00BCD4; }
    .cm-del { background: #e25555; }
    .cm-none { padding: 36px 0; text-align: center; color: #8b93a7; }
    .cm-modal { position: fixed; inset: 0; background: rgba(24, 28, 38, .45); display: none; align-items: center; justify-content: center; z-index: 3000; padding: 16px; }
    .cm-modal.is-open { display: flex; }
    .cm-dialog { width: 100%; max-width: 560px; background: #fff; border-radius: 16px; padding: 18px 18px 16px; box-shadow: 0 20px 50px rgba(0,0,0,.18); }
    .cm-dialog h2 { margin: 0; font-size: 18px; font-weight: 700; }
    .cm-dialog-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .cm-x { border: 0; background: transparent; font-size: 22px; line-height: 1; color: #667085; }
    .cm-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .cm-field { margin-bottom: 4px; }
    .cm-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #344054; }
    .cm-field input {
        width: 100%; height: 40px; border: 1px solid #d0d5dd; border-radius: 8px; padding: 0 12px;
    }
    .cm-req { color: #d92d20; }
    .cm-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
    .cm-cancel { height: 38px; padding: 0 16px; border-radius: 8px; border: 1px solid #d0d5dd; background: #fff; }
    .cm-save { height: 38px; padding: 0 16px; border-radius: 8px; border: 0; background: #1565C0; color: #fff; font-weight: 700; }
    .cm-save:hover { background: #0D47A1; }
    .cm-error { color: #d92d20; font-size: 12px; margin-top: 4px; }
    @media (max-width: 700px) {
        .cm-page { margin: -18px -12px; padding: 16px 12px 28px; }
        .cm-bar { flex-wrap: wrap; }
        .cm-search { min-width: 100%; order: 3; }
        .cm-grid { grid-template-columns: 1fr; }
        .cm-table { min-width: 640px; }
    }
</style>
@endpush

@section('content')
<div class="cm-page">
    <h1 class="cm-title">Customer Management</h1>
    <p class="cm-sub">Manage your customer accounts</p>

    <div class="cm-card">
        <div class="cm-bar">
            <div class="cm-count">Customers (<span id="cm-count">{{ $customers->count() }}</span>)</div>
            <div class="cm-search">
                <i class="fa fa-search"></i>
                <input type="search" id="cm-filter" placeholder="Search customers..." autocomplete="off">
            </div>
            @if($canCreate)
                <button type="button" class="cm-add" id="cm-open"><i class="fa fa-plus"></i> Add Customer</button>
            @endif
        </div>

        @if($customers->isEmpty())
            <div class="cm-none">No customers yet.</div>
        @else
            <div class="table-responsive">
                <table class="cm-table">
                    <thead>
                        <tr>
                            <th>CC Code</th>
                            <th>Customer Name</th>
                            <th>Mobile</th>
                            <th>Address</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="cm-rows">
                        @foreach($customers as $customer)
                            @php
                                $mobile = $customer->mobile ?: $customer->phone;
                                $haystack = strtolower(trim($customer->displayCode() . ' ' . $customer->name . ' ' . $mobile . ' ' . $customer->address));
                            @endphp
                            <tr data-search="{{ $haystack }}">
                                <td class="cm-code"><a href="{{ route('customers.transactions', $customer) }}">{{ $customer->displayCode() }}</a></td>
                                <td class="cm-name"><a href="{{ route('customers.transactions', $customer) }}">{{ $customer->name }}</a></td>
                                <td>{{ $mobile ?: '—' }}</td>
                                <td>{{ $customer->address ?: '—' }}</td>
                                <td class="cm-actions">
                                    <a class="btn btn-primary btn-xs cm-view" href="{{ route('customers.transactions', $customer) }}"><i class="fa fa-eye"></i> View</a>
                                    @if($canUpdate)
                                        <button type="button" class="cm-edit" title="Edit"
                                            data-url="{{ route('customers.master.update', $customer) }}"
                                            data-code="{{ $customer->displayCode() }}"
                                            data-name="{{ $customer->name }}"
                                            data-mobile="{{ $mobile }}"
                                            data-address="{{ $customer->address }}">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                    @endif
                                    @if($canDelete)
                                        <form method="post" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cm-del" title="Delete"><i class="fa fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($canCreate || $canUpdate)
<div class="cm-modal {{ $errors->any() ? 'is-open' : '' }}" id="cm-modal">
    <div class="cm-dialog" role="dialog" aria-modal="true" aria-labelledby="cm-dialog-title">
        <div class="cm-dialog-head">
            <h2 id="cm-dialog-title">{{ $editing ? 'Edit Customer' : 'Add Customer' }}</h2>
            <button type="button" class="cm-x" id="cm-close" aria-label="Close">&times;</button>
        </div>
        <form method="post" action="{{ $formAction }}" id="cm-form">
            @csrf
            <input type="hidden" name="_method" id="cm-method" value="PUT" {{ $editing ? '' : 'disabled' }}>
            <input type="hidden" name="_form_action" id="cm-form-action" value="{{ $formAction }}">
            <div class="cm-grid">
                <div class="cm-field">
                    <label for="cc_number">CC Number</label>
                    <input type="text" name="cc_number" id="cc_number" value="{{ old('cc_number', $nextCustomerCode) }}" readonly>
                </div>
                <div class="cm-field">
                    <label for="customer_name">Customer Name <span class="cm-req">*</span></label>
                    <input type="text" name="customer_name" id="customer_name" placeholder="e.g. MANGOLEAV HOTEL" value="{{ old('customer_name') }}" required>
                    @error('customer_name')<div class="cm-error">{{ $message }}</div>@enderror
                </div>
                <div class="cm-field">
                    <label for="mobile">Mobile No</label>
                    <input type="text" name="mobile" id="mobile" placeholder="Mobile number" value="{{ old('mobile') }}">
                    @error('mobile')<div class="cm-error">{{ $message }}</div>@enderror
                </div>
                <div class="cm-field">
                    <label for="address">Address</label>
                    <input type="text" name="address" id="address" placeholder="Address" value="{{ old('address') }}">
                    @error('address')<div class="cm-error">{{ $message }}</div>@enderror
                </div>
                <div class="cm-field">
                    <label for="portal_pin">Portal PIN</label>
                    <input type="password" name="portal_pin" id="portal_pin" inputmode="numeric" maxlength="4" autocomplete="new-password" placeholder="4 digits so they can sign in">
                    @error('portal_pin')<div class="cm-error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="cm-foot">
                <button type="button" class="cm-cancel" id="cm-cancel">Cancel</button>
                <button type="submit" class="cm-save">Save Customer</button>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var modal = document.getElementById('cm-modal');
    var form = document.getElementById('cm-form');
    var title = document.getElementById('cm-dialog-title');
    var method = document.getElementById('cm-method');
    var formAction = document.getElementById('cm-form-action');
    var codeInput = document.getElementById('cc_number');
    var nameInput = document.getElementById('customer_name');
    var mobileInput = document.getElementById('mobile');
    var addressInput = document.getElementById('address');
    var pinInput = document.getElementById('portal_pin');
    var storeUrl = @json($storeUrl);
    var nextCode = @json($nextCustomerCode);

    function openModal() { if (modal) modal.classList.add('is-open'); }
    function closeModal() { if (modal) modal.classList.remove('is-open'); }

    form.addEventListener('submit', function () {
        formAction.value = form.action;
    });

    var opener = document.getElementById('cm-open');
    if (opener) {
        opener.addEventListener('click', function () {
            form.action = storeUrl;
            formAction.value = storeUrl;
            method.disabled = true;
            title.textContent = 'Add Customer';
            codeInput.value = nextCode;
            nameInput.value = '';
            mobileInput.value = '';
            addressInput.value = '';
            if (pinInput) pinInput.value = '';
            openModal();
            codeInput.focus();
        });
    }
    document.getElementById('cm-close').addEventListener('click', closeModal);
    document.getElementById('cm-cancel').addEventListener('click', closeModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });
    document.querySelectorAll('.cm-edit').forEach(function (button) {
        button.addEventListener('click', function () {
            form.action = button.getAttribute('data-url');
            formAction.value = form.action;
            method.disabled = false;
            title.textContent = 'Edit Customer';
            codeInput.value = button.getAttribute('data-code') || '';
            nameInput.value = button.getAttribute('data-name') || '';
            mobileInput.value = button.getAttribute('data-mobile') || '';
            addressInput.value = button.getAttribute('data-address') || '';
            if (pinInput) pinInput.value = '';
            openModal();
            codeInput.focus();
        });
    });
})();
</script>
@endif
<script>
(function () {
    var filter = document.getElementById('cm-filter');
    var count = document.getElementById('cm-count');
    if (filter) {
        filter.addEventListener('input', function () {
            var query = filter.value.toLowerCase().trim();
            var visible = 0;
            document.querySelectorAll('#cm-rows tr').forEach(function (row) {
                var match = (row.getAttribute('data-search') || '').indexOf(query) !== -1;
                row.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            if (count) count.textContent = String(visible);
        });
    }
})();
</script>
@endsection
