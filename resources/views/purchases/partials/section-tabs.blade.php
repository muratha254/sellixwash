@php
    $onPurchases = request()->routeIs('purchases.index');
    $onSuppliers = request()->routeIs('suppliers.index', 'suppliers.create', 'suppliers.edit');
@endphp
<div class="pu-tabs">
    @if(auth()->user()->hasPermission('purchases.view'))
        <a href="{{ route('purchases.index') }}" class="{{ $onPurchases ? 'active' : '' }}">Purchase List</a>
    @endif
    @if(auth()->user()->hasPermission('suppliers.view'))
        <a href="{{ route('suppliers.index') }}" class="{{ $onSuppliers ? 'active' : '' }}">Suppliers</a>
    @endif
</div>
<style>
    .pu-tabs { display: flex; gap: 8px; margin-bottom: 14px; }
    .pu-tabs a { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 8px 14px; color: #4b5563; font-weight: 700; }
    .pu-tabs a.active { background: #3c8dbc; border-color: #3c8dbc; color: #fff; }
</style>
