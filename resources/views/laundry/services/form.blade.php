@extends('layouts.fleet')

@section('title', $service->exists ? 'Edit Service' : 'Add Service')

@section('content')
@php
    $rateRows = old('rates', $service->exists
        ? $service->rates->map(function ($rate) {
            return ['name' => $rate->name, 'price' => $rate->price];
        })->all()
        : [['name' => '', 'price' => '']]);
    if ($rateRows === []) {
        $rateRows = [['name' => '', 'price' => '']];
    }
@endphp
<style>
    .lf { max-width: 760px; background: #fff; border: 1px solid #e6ebf2; border-radius: 12px; padding: 18px; }
    .lf h1 { margin: 0 0 6px; font-size: 22px; }
    .lf p { color: #6b7686; margin-top: 0; }
    .lf label { display: block; font-size: 12px; color: #6b7686; margin: 12px 0 4px; }
    .lf input[type="text"], .lf input[type="number"], .lf select, .lf textarea { width: 100%; border: 1px solid #e3e8ef; border-radius: 8px; padding: 8px 10px; }
    .lf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .lf-checks { display: flex; gap: 16px; margin-top: 12px; }
    .lf-rate { display: grid; grid-template-columns: 1fr 140px 70px; gap: 8px; margin-bottom: 8px; }
    .lf button, .lf .lf-back { border: 0; border-radius: 8px; padding: 8px 14px; font-weight: 700; }
    .lf-save { background: #5b4dff; color: #fff; }
    .lf-add { background: #f4f1ea; }
    .lf-error { color: #a12626; }
</style>
<form class="lf" method="post" action="{{ $service->exists ? route('laundry-services.update', $service) : route('laundry-services.store') }}">
    @csrf
    @if($service->exists) @method('PUT') @endif
    <h1>{{ $service->exists ? 'Edit Service' : 'Add Service' }}</h1>
    <p>Prices here are what the POS uses. Changing a price does not change orders already saved.</p>
    @if($errors->any())<div class="lf-error">{{ $errors->first() }}</div>@endif

    <label for="name">Service name</label>
    <input id="name" name="name" type="text" value="{{ old('name', $service->name) }}" required>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="2">{{ old('description', $service->description) }}</textarea>

    <div class="lf-grid">
        <div>
            <label for="section">Category</label>
            <select id="section" name="section">
                @foreach($sections as $key => $label)
                    <option value="{{ $key }}" {{ old('section', $service->section) === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="pricing_method">Pricing method</label>
            <select id="pricing_method" name="pricing_method">
                @foreach($methods as $key => $label)
                    <option value="{{ $key }}" {{ old('pricing_method', $service->pricing_method) === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="price">Price</label>
            <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $service->price) }}" required>
        </div>
        <div id="min-wrap">
            <label for="min_billable_weight">Minimum billable weight (KG)</label>
            <input id="min_billable_weight" name="min_billable_weight" type="number" min="0" step="0.001" value="{{ old('min_billable_weight', $service->min_billable_weight) }}">
        </div>
    </div>

    <div class="lf-checks">
        <label><input type="checkbox" name="is_independent" value="1" {{ old('is_independent', $service->is_independent) ? 'checked' : '' }}> Independent — can be sold on its own</label>
        <label><input type="checkbox" name="is_optional" value="1" {{ old('is_optional', $service->is_optional) ? 'checked' : '' }}> Optional</label>
        <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}> Active</label>
    </div>

    <div id="rates-wrap">
        <label>Sizes and item types</label>
        <p>Leave this blank to use the price above. Add a row when a size, such as Single or King, has its own price.</p>
        <div id="rate-rows">
            @foreach($rateRows as $rate)
                <div class="lf-rate">
                    <input type="text" name="rates[{{ $loop->index }}][name]" value="{{ $rate['name'] }}" placeholder="Size or item type">
                    <input type="number" name="rates[{{ $loop->index }}][price]" value="{{ $rate['price'] }}" min="0" step="0.01" placeholder="Price">
                    <button type="button" class="lf-add lf-remove">Remove</button>
                </div>
            @endforeach
        </div>
        <button type="button" class="lf-add" id="add-rate">Add size</button>
    </div>

    <div style="margin-top:16px;display:flex;gap:8px;">
        <button class="lf-save" type="submit">Save</button>
        <a class="lf-back" href="{{ route('laundry-services.index') }}">Back</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var method = document.getElementById('pricing_method');
    var rows = document.getElementById('rate-rows');
    function toggle() {
        var fixed = method.value === 'fixed';
        var kg = method.value === 'per_kg';
        document.getElementById('rates-wrap').style.display = fixed ? 'none' : '';
        document.getElementById('min-wrap').style.display = kg ? '' : 'none';
    }
    method.addEventListener('change', toggle);
    document.getElementById('add-rate').addEventListener('click', function () {
        var index = rows.querySelectorAll('.lf-rate').length;
        var row = document.createElement('div');
        row.className = 'lf-rate';
        row.innerHTML = '<input type="text" name="rates[' + index + '][name]" placeholder="Size or item type">'
            + '<input type="number" name="rates[' + index + '][price]" min="0" step="0.01" placeholder="Price">'
            + '<button type="button" class="lf-add lf-remove">Remove</button>';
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
