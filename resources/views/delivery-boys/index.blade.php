@extends('layouts.fleet')

@section('title', 'Delivery Boy Management')

@php
    $storeUrl = route('delivery-boys.store');
    $formAction = old('_form_action', $storeUrl);
    $editing = $errors->any() && $formAction !== $storeUrl;
@endphp

@push('css')
<style>
    .db-page { margin: -18px; padding: 22px 26px 40px; background: #f6f0e6; min-height: calc(100vh - 64px); }
    .db-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
    .db-title { margin: 0; font-size: 28px; font-weight: 700; color: #1f2430; }
    .db-sub { margin: 4px 0 0; color: #8b93a7; font-size: 14px; }
    .db-add {
        border: 0; background: #5b4dff; color: #fff; height: 40px; padding: 0 16px;
        border-radius: 10px; font-weight: 700; white-space: nowrap;
    }
    .db-add:hover { background: #493ce0; color: #fff; }
    .db-searchbar {
        display: flex; align-items: center; gap: 10px; background: #fff; border-radius: 14px;
        padding: 8px 8px 8px 14px; box-shadow: 0 8px 24px rgba(31, 36, 48, .05); margin-bottom: 18px;
    }
    .db-searchbar > i { color: #9aa3b5; }
    .db-searchbar input {
        flex: 1; border: 0; height: 36px; outline: none; background: transparent; min-width: 0;
    }
    .db-searchbar select {
        height: 36px; border: 1px solid #e6e8ee; border-radius: 10px; padding: 0 10px; background: #fff; color: #344054;
    }
    .db-grid { display: grid; grid-template-columns: repeat(auto-fill, 300px); gap: 16px; }
    .db-card { background: #fff; border-radius: 18px; padding: 14px; box-shadow: 0 10px 24px rgba(80, 50, 20, .06); }
    .db-top { display: flex; align-items: flex-start; gap: 10px; }
    .db-avatar {
        width: 44px; height: 44px; border-radius: 50%; background: #f2f4f7; color: #667085;
        display: flex; align-items: center; justify-content: center; font-weight: 700; flex: none;
    }
    .db-name { font-weight: 700; color: #1f2430; line-height: 1.2; }
    .db-vehicle { color: #5b4dff; font-size: 13px; margin-top: 3px; }
    .db-vehicle i { margin-right: 4px; }
    .db-actions { margin-left: auto; display: flex; gap: 6px; }
    .db-actions form { display: inline; }
    .db-edit, .db-del { width: 30px; height: 30px; border: 0; border-radius: 8px; color: #fff; }
    .db-edit { background: #f0b429; }
    .db-del { background: #e25555; }
    .db-meta { margin-top: 12px; background: #f7f8fb; border-radius: 12px; padding: 10px 12px; color: #667085; font-size: 13px; }
    .db-meta div { margin: 4px 0; }
    .db-meta i { width: 16px; margin-right: 6px; color: #98a2b3; }
    .db-none { padding: 36px 0; text-align: center; color: #8b93a7; }
    .db-modal { position: fixed; inset: 0; background: rgba(24, 28, 38, .45); display: none; align-items: center; justify-content: center; z-index: 3000; padding: 16px; }
    .db-modal.is-open { display: flex; }
    .db-dialog { width: 100%; max-width: 640px; background: #fff; border-radius: 16px; padding: 18px 18px 16px; box-shadow: 0 20px 50px rgba(0,0,0,.18); }
    .db-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 16px; }
    .db-span { grid-column: 1 / -1; }
    .db-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }
    .db-dialog h2 { margin: 0; font-size: 18px; font-weight: 700; }
    .db-dialog-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .db-x { border: 0; background: transparent; font-size: 22px; line-height: 1; color: #667085; }
    .db-field { margin-bottom: 12px; }
    .db-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #344054; }
    .db-field input, .db-field select { width: 100%; height: 40px; border: 1px solid #d0d5dd; border-radius: 8px; padding: 0 12px; }
    .db-req { color: #d92d20; }
    .db-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
    .db-cancel { height: 38px; padding: 0 16px; border-radius: 8px; border: 1px solid #d0d5dd; background: #fff; }
    .db-save { height: 38px; padding: 0 16px; border-radius: 8px; border: 0; background: #5b4dff; color: #fff; font-weight: 700; }
    .db-error { color: #d92d20; font-size: 12px; margin-top: 4px; }
    @media (max-width: 700px) {
        .db-page { margin: -18px -12px; padding: 16px 12px 28px; }
        .db-head, .db-searchbar { flex-wrap: wrap; }
        .db-grid, .db-form-grid { grid-template-columns: 1fr; }
        .db-span { grid-column: auto; }
    }
</style>
@endpush

@section('content')
<div class="db-page">
    <div class="db-head">
        <div>
            <h1 class="db-title">Delivery Boy Management</h1>
            <p class="db-sub">Manage delivery staff profiles, vehicles, and credentials</p>
        </div>
        @if($canManage)
            <button type="button" class="db-add" id="db-open"><i class="fa fa-plus"></i> Add Delivery Boy</button>
        @endif
    </div>

    <div class="db-searchbar">
        <i class="fa fa-search"></i>
        <input type="search" id="db-filter" placeholder="Search by name, mobile, vehicle or ID number..." autocomplete="off">
        <select id="db-vehicle-filter" aria-label="Vehicle">
            <option value="">All Vehicles</option>
            @foreach($vehicles as $vehicle)
                <option value="{{ $vehicle }}">{{ $vehicle }}</option>
            @endforeach
        </select>
    </div>

    @if($boys->isEmpty())
        <div class="db-none">No delivery boys yet.</div>
    @else
        <div class="db-grid" id="db-grid">
            @foreach($boys as $boy)
                @php
                    $haystack = strtolower(trim($boy->name . ' ' . $boy->mobile . ' ' . $boy->vehicle . ' ' . $boy->aadhar . ' ' . $boy->address));
                @endphp
                <article class="db-card" data-search="{{ $haystack }}" data-vehicle="{{ $boy->vehicle }}">
                    <div class="db-top">
                        <div class="db-avatar">
                            @if($boy->photo_path)
                                <img src="{{ asset('storage/' . ltrim($boy->photo_path, '/')) }}" alt="{{ $boy->name }}">
                            @else
                                {{ $boy->initial() }}
                            @endif
                        </div>
                        <div>
                            <div class="db-name">{{ $boy->name }}</div>
                            <div class="db-vehicle"><i class="fa fa-motorcycle"></i> {{ $boy->vehicle }}</div>
                        </div>
                        @if($canManage)
                            <div class="db-actions">
                                <button type="button" class="db-edit" title="Edit"
                                    data-url="{{ route('delivery-boys.update', $boy) }}"
                                    data-name="{{ $boy->name }}"
                                    data-mobile="{{ $boy->mobile }}"
                                    data-vehicle="{{ $boy->vehicle }}"
                                    data-aadhar="{{ $boy->aadhar }}"
                                    data-address="{{ $boy->address }}">
                                    <i class="fa fa-pencil"></i>
                                </button>
                                <form method="post" action="{{ route('delivery-boys.destroy', $boy) }}" onsubmit="return confirm('Delete this delivery boy?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="db-del" title="Delete"><i class="fa fa-trash"></i></button>
                                </form>
                            </div>
                        @endif
                    </div>
                    <div class="db-meta">
                        <div><i class="fa fa-phone"></i> {{ $boy->mobile ?: 'N/A' }}</div>
                        <div><i class="fa fa-id-card-o"></i> ID Number: {{ $boy->aadhar ?: 'N/A' }}</div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>

@if($canManage)
<div class="db-modal {{ $errors->any() ? 'is-open' : '' }}" id="db-modal">
    <div class="db-dialog" role="dialog" aria-modal="true" aria-labelledby="db-dialog-title">
        <div class="db-dialog-head">
            <h2 id="db-dialog-title">{{ $editing ? 'Edit Delivery Boy' : 'Add Delivery Boy' }}</h2>
            <button type="button" class="db-x" id="db-close" aria-label="Close">&times;</button>
        </div>
        <form method="post" action="{{ $formAction }}" id="db-form" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="db-method" value="PUT" {{ $editing ? '' : 'disabled' }}>
            <input type="hidden" name="_form_action" id="db-form-action" value="{{ $formAction }}">
            <div class="db-form-grid">
                <div class="db-field">
                    <label for="name">Delivery Boy Name <span class="db-req">*</span></label>
                    <input type="text" name="name" id="name" placeholder="e.g. Rohit Sharma" value="{{ old('name') }}" required>
                    @error('name')<div class="db-error">{{ $message }}</div>@enderror
                </div>
                <div class="db-field">
                    <label for="mobile">Mobile No <span class="db-req">*</span></label>
                    <input type="text" name="mobile" id="mobile" placeholder="e.g. 9876543210" value="{{ old('mobile') }}" required>
                    @error('mobile')<div class="db-error">{{ $message }}</div>@enderror
                </div>
                <div class="db-field">
                    <label for="vehicle">Vehicle Type <span class="db-req">*</span></label>
                    <select name="vehicle" id="vehicle" required>
                        <option value="">-- Select Vehicle --</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle }}" {{ old('vehicle') === $vehicle ? 'selected' : '' }}>{{ $vehicle }}</option>
                        @endforeach
                    </select>
                    @error('vehicle')<div class="db-error">{{ $message }}</div>@enderror
                </div>
                <div class="db-field">
                    <label for="aadhar">ID Number</label>
                    <input type="text" name="aadhar" id="aadhar" placeholder="e.g. 12345678" value="{{ old('aadhar') }}">
                    @error('aadhar')<div class="db-error">{{ $message }}</div>@enderror
                </div>
                <div class="db-field">
                    <label for="password">Password <span class="db-req" id="db-password-mark">*</span></label>
                    <input type="password" name="password" id="password" placeholder="Enter password" autocomplete="new-password" {{ $editing ? '' : 'required' }}>
                    @error('password')<div class="db-error">{{ $message }}</div>@enderror
                </div>
                <div class="db-field">
                    <label for="photo">Photo</label>
                    <input type="file" name="photo" id="photo" accept="image/*">
                    @error('photo')<div class="db-error">{{ $message }}</div>@enderror
                </div>
                <div class="db-field db-span">
                    <label for="address">Address</label>
                    <input type="text" name="address" id="address" placeholder="Full address" value="{{ old('address') }}">
                    @error('address')<div class="db-error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="db-foot">
                <button type="button" class="db-cancel" id="db-cancel">Cancel</button>
                <button type="submit" class="db-save">Save Delivery Boy</button>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var modal = document.getElementById('db-modal');
    var form = document.getElementById('db-form');
    var title = document.getElementById('db-dialog-title');
    var method = document.getElementById('db-method');
    var formAction = document.getElementById('db-form-action');
    var nameInput = document.getElementById('name');
    var mobileInput = document.getElementById('mobile');
    var vehicleInput = document.getElementById('vehicle');
    var aadharInput = document.getElementById('aadhar');
    var passwordInput = document.getElementById('password');
    var addressInput = document.getElementById('address');
    var photoInput = document.getElementById('photo');
    var passwordMark = document.getElementById('db-password-mark');
    var storeUrl = @json($storeUrl);

    function openModal() { modal.classList.add('is-open'); }
    function closeModal() { modal.classList.remove('is-open'); }

    form.addEventListener('submit', function () {
        formAction.value = form.action;
    });

    document.getElementById('db-open').addEventListener('click', function () {
        form.action = storeUrl;
        formAction.value = storeUrl;
        method.disabled = true;
        title.textContent = 'Add Delivery Boy';
        nameInput.value = '';
        mobileInput.value = '';
        vehicleInput.value = '';
        aadharInput.value = '';
        passwordInput.value = '';
        passwordInput.required = true;
        passwordInput.placeholder = 'Enter password';
        passwordMark.style.display = '';
        addressInput.value = '';
        photoInput.value = '';
        openModal();
        nameInput.focus();
    });
    document.getElementById('db-close').addEventListener('click', closeModal);
    document.getElementById('db-cancel').addEventListener('click', closeModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });
    document.querySelectorAll('.db-edit').forEach(function (button) {
        button.addEventListener('click', function () {
            form.action = button.getAttribute('data-url');
            formAction.value = form.action;
            method.disabled = false;
            title.textContent = 'Edit Delivery Boy';
            nameInput.value = button.getAttribute('data-name') || '';
            mobileInput.value = button.getAttribute('data-mobile') || '';
            vehicleInput.value = button.getAttribute('data-vehicle') || '';
            aadharInput.value = button.getAttribute('data-aadhar') || '';
            passwordInput.value = '';
            passwordInput.required = false;
            passwordInput.placeholder = 'Leave blank to keep the current password';
            passwordMark.style.display = 'none';
            addressInput.value = button.getAttribute('data-address') || '';
            photoInput.value = '';
            openModal();
            nameInput.focus();
        });
    });
})();
</script>
@endif
<script>
(function () {
    var filter = document.getElementById('db-filter');
    var vehicle = document.getElementById('db-vehicle-filter');
    function apply() {
        var query = filter ? filter.value.toLowerCase().trim() : '';
        var selected = vehicle ? vehicle.value : '';
        document.querySelectorAll('#db-grid .db-card').forEach(function (card) {
            var textMatch = (card.getAttribute('data-search') || '').indexOf(query) !== -1;
            var vehicleMatch = !selected || card.getAttribute('data-vehicle') === selected;
            card.style.display = textMatch && vehicleMatch ? '' : 'none';
        });
    }
    if (filter) filter.addEventListener('input', apply);
    if (vehicle) vehicle.addEventListener('change', apply);
})();
</script>
@endsection
