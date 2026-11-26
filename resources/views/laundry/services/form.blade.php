@extends('layouts.fleet')

@php
    $isEdit = $service->exists;
    $rateRows = old('rates', $isEdit
        ? $service->rates->map(function ($rate) {
            return ['name' => $rate->name, 'price' => $rate->price];
        })->all()
        : [['name' => '', 'price' => '']]);
    if ($rateRows === []) {
        $rateRows = [['name' => '', 'price' => '']];
    }
@endphp

@section('title', $isEdit ? 'Edit Service' : 'Add Service')

@section('content')
@include('layouts.partials.page-header', [
    'title' => $isEdit ? 'Edit Service' : 'Add Service',
    'subtitle' => 'Prices here are what the POS uses',
    'backUrl' => route('laundry-services.index'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Service Management', 'url' => route('laundry-services.index')],
        ['label' => $isEdit ? 'Edit Service' : 'Add Service'],
    ],
])

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form class="sx-item-form" method="post" action="{{ $isEdit ? route('laundry-services.update', $service) : route('laundry-services.store') }}" style="max-width:820px;">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="sx-box">
        <div class="sx-box-body">
            <p class="text-muted">Changing a price does not change orders already saved.</p>
            <div class="form-group">
                <label class="sx-req" for="name">Service name *</label>
                <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $service->name) }}" required>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="2">{{ old('description', $service->description) }}</textarea>
            </div>
            <div class="row">
                <div class="col-sm-6">
                    <div class="form-group">
                        <label for="section">Category</label>
                        <select id="section" name="section" class="form-control">
                            @foreach($sections as $key => $label)
                                <option value="{{ $key }}" {{ old('section', $service->section) === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        <label for="pricing_method">Pricing method</label>
                        <select id="pricing_method" name="pricing_method" class="form-control">
                            @foreach($methods as $key => $label)
                                <option value="{{ $key }}" {{ old('pricing_method', $service->pricing_method) === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        <label for="price">Price</label>
                        <input id="price" name="price" type="number" class="form-control" min="0" step="0.01" value="{{ old('price', $service->price) }}" required>
                    </div>
                </div>
                <div class="col-sm-6" id="min-wrap">
                    <div class="form-group">
                        <label for="min_billable_weight">Minimum billable weight (KG)</label>
                        <input id="min_billable_weight" name="min_billable_weight" type="number" class="form-control" min="0" step="0.001" value="{{ old('min_billable_weight', $service->min_billable_weight) }}">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="checkbox-inline"><input type="checkbox" name="is_independent" value="1" {{ old('is_independent', $service->is_independent) ? 'checked' : '' }}> Independent — can be sold on its own</label>
                <label class="checkbox-inline"><input type="checkbox" name="is_optional" value="1" {{ old('is_optional', $service->is_optional) ? 'checked' : '' }}> Optional</label>
                <label class="checkbox-inline"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}> Active</label>
            </div>
            <div id="rates-wrap">
                <label>Sizes and item types</label>
                <p class="text-muted">Leave this blank to use the price above. Add a row when a size, such as Single or King, has its own price.</p>
                <div id="rate-rows">
                    @foreach($rateRows as $rate)
                        <div class="row lf-rate" style="margin-bottom:8px;">
                            <div class="col-sm-6"><input type="text" class="form-control" name="rates[{{ $loop->index }}][name]" value="{{ $rate['name'] }}" placeholder="Size or item type"></div>
                            <div class="col-sm-4"><input type="number" class="form-control" name="rates[{{ $loop->index }}][price]" value="{{ $rate['price'] }}" min="0" step="0.01" placeholder="Price"></div>
                            <div class="col-sm-2"><button type="button" class="btn btn-default btn-sm lf-remove">Remove</button></div>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-default btn-sm" id="add-rate">Add size</button>
            </div>
            <div class="sx-form-actions">
                <button class="btn btn-success" type="submit">Save</button>
                <a class="btn btn-warning" href="{{ route('laundry-services.index') }}">Close</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var method = document.getElementById('pricing_method');
    var rows = document.getElementById('rate-rows');
    function toggle() {
        document.getElementById('rates-wrap').style.display = method.value === 'fixed' ? 'none' : '';
        document.getElementById('min-wrap').style.display = method.value === 'per_kg' ? '' : 'none';
    }
    method.addEventListener('change', toggle);
    document.getElementById('add-rate').addEventListener('click', function () {
        var index = rows.querySelectorAll('.lf-rate').length;
        var row = document.createElement('div');
        row.className = 'row lf-rate';
        row.style.marginBottom = '8px';
        row.innerHTML = '<div class="col-sm-6"><input type="text" class="form-control" name="rates[' + index + '][name]" placeholder="Size or item type"></div>'
            + '<div class="col-sm-4"><input type="number" class="form-control" name="rates[' + index + '][price]" min="0" step="0.01" placeholder="Price"></div>'
            + '<div class="col-sm-2"><button type="button" class="btn btn-default btn-sm lf-remove">Remove</button></div>';
        rows.appendChild(row);
    });
    rows.addEventListener('click', function (event) {
        if (event.target.classList.contains('lf-remove') && rows.querySelectorAll('.lf-rate').length > 1) {
            event.target.closest('.lf-rate').remove();
        }
    });
    toggle();
})();
</script>
@endpush
