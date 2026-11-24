@extends('layouts.fleet')

@section('title', 'Services')

@section('content')
<style>
    .ls-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
    .ls-head h1 { margin: 0; font-size: 22px; }
    .ls-head p { margin: 4px 0 0; color: #6b7686; }
    .ls-add, .ls-link { background: #5b4dff; color: #fff; border-radius: 8px; padding: 8px 14px; font-weight: 700; }
    .ls-table { width: 100%; background: #fff; border-collapse: collapse; border-radius: 12px; overflow: hidden; }
    .ls-table th { background: #8a5a2b; color: #fff; text-align: left; padding: 10px; font-size: 13px; }
    .ls-table td { padding: 10px; border-bottom: 1px solid #f0f2f6; vertical-align: top; }
    .ls-off { opacity: .55; }
    .ls-btn { border: 0; background: #f4f1ea; border-radius: 6px; padding: 4px 8px; }
    .ls-add { text-decoration: none; border: 0; cursor: pointer; }
    .ls-modal { position: fixed; inset: 0; background: rgba(20, 24, 33, .45); display: none; align-items: flex-start; justify-content: center; padding: 32px 16px; z-index: 4000; overflow: auto; }
    .ls-modal.open { display: flex; }
    .ls-dialog { width: min(760px, 100%); background: #fff; border-radius: 12px; padding: 18px; }
    .ls-dialog h2 { margin: 0 0 6px; }
    .ls-dialog p { color: #6b7686; margin-top: 0; }
    .ls-dialog label { display: block; font-size: 12px; color: #6b7686; margin: 12px 0 4px; }
    .ls-dialog input[type="text"], .ls-dialog input[type="number"], .ls-dialog select, .ls-dialog textarea { width: 100%; border: 1px solid #e3e8ef; border-radius: 8px; padding: 8px 10px; }
    .ls-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .ls-checks { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 12px; }
    .ls-checks label { margin: 0; color: #243044; }
    .ls-rate { display: grid; grid-template-columns: 1fr 140px 80px; gap: 8px; margin-bottom: 8px; }
    .ls-save { background: #5b4dff; color: #fff; border: 0; border-radius: 8px; padding: 8px 14px; font-weight: 700; }
    .ls-plain { background: #f4f1ea; border: 0; border-radius: 8px; padding: 8px 14px; font-weight: 700; }
    .ls-error { color: #a12626; margin-bottom: 8px; }
</style>
<div class="ls-head">
    <div>
        <h1>Service Management</h1>
        <p>Add the services that appear in the POS lists. Set the category, the pricing method, and the price.</p>
    </div>
    @if($canCreate)
        <button type="button" class="ls-add" id="ls-open">Add Service</button>
    @endif
</div>
@if($errors->any())
    <div class="ls-error">{{ $errors->first() }}</div>
@endif
<table class="ls-table">
    <thead>
        <tr>
            <th>Service</th>
            <th>Category</th>
            <th>Pricing</th>
            <th>Price</th>
            <th>Min KG</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        @forelse($services as $service)
            <tr class="{{ $service->is_active ? '' : 'ls-off' }}">
                <td>
                    <strong>{{ $service->name }}</strong>
                    @if($service->description)<div style="color:#6b7686;font-size:12px;">{{ $service->description }}</div>@endif
                    <div style="font-size:12px;color:#6b7686;">
                        {{ $service->is_independent ? 'Independent' : 'Add-on' }}
                        {{ $service->is_optional ? ' · Optional' : '' }}
                        {{ $service->is_active ? '' : ' · Inactive' }}
                    </div>
                </td>
                <td>{{ $service->sectionLabel() }}</td>
                <td>{{ $service->methodLabel() }}</td>
                <td>
                    @if($service->rates->isNotEmpty())
                        @foreach($service->rates as $rate)
                            <div>{{ $rate->name }} · {{ number_format((float) $rate->price, 2) }}</div>
                        @endforeach
                    @else
                        {{ number_format((float) $service->price, 2) }}
                    @endif
                </td>
                <td>{{ $service->min_billable_weight !== null ? rtrim(rtrim(number_format((float) $service->min_billable_weight, 3), '0'), '.') : '—' }}</td>
                <td>
                    @if($canUpdate)
                        <a class="ls-btn" href="{{ route('laundry-services.edit', $service) }}">Edit</a>
                        <form action="{{ route('laundry-services.deactivate', $service) }}" method="post" style="display:inline;">
                            @csrf
                            <button class="ls-btn" type="submit">{{ $service->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No services yet. Use Add Service to create the first one.</td></tr>
        @endforelse
    </tbody>
</table>

@if($canCreate)
<div class="ls-modal {{ $errors->any() ? 'open' : '' }}" id="ls-modal">
    <form class="ls-dialog" method="post" action="{{ route('laundry-services.store') }}">
        @csrf
        <h2>Add Service</h2>
        <p>This service is added to the matching POS dropdown. Orders already saved keep their old price.</p>
        <label for="name">Service name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="Normal Washing">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="2">{{ old('description') }}</textarea>
        <div class="ls-grid">
            <div>
                <label for="section">Category</label>
                <select id="section" name="section">
                    @foreach($sections as $key => $label)
                        <option value="{{ $key }}" {{ old('section', 'washing') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="pricing_method">Pricing method</label>
                <select id="pricing_method" name="pricing_method">
                    @foreach($methods as $key => $label)
                        <option value="{{ $key }}" {{ old('pricing_method', 'per_kg') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="price">Price</label>
                <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', '0') }}" required>
            </div>
            <div id="min-wrap">
                <label for="min_billable_weight">Minimum billable weight (KG)</label>
                <input id="min_billable_weight" name="min_billable_weight" type="number" min="0" step="0.001" value="{{ old('min_billable_weight') }}">
            </div>
        </div>
        <div class="ls-checks">
            <label><input type="checkbox" name="is_independent" value="1" {{ old('is_independent', '1') ? 'checked' : '' }}> Can be sold on its own</label>
            <label><input type="checkbox" name="is_optional" value="1" {{ old('is_optional') ? 'checked' : '' }}> Optional</label>
            <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
        </div>
        <div id="rates-wrap">
            <label>Sizes and item types</label>
            <p>Leave blank to use the price above. Add a row for a size such as Single, Double, or King.</p>
            <div id="rate-rows">
                <div class="ls-rate">
                    <input type="text" name="rates[0][name]" value="{{ old('rates.0.name') }}" placeholder="Size or item type">
                    <input type="number" name="rates[0][price]" value="{{ old('rates.0.price') }}" min="0" step="0.01" placeholder="Price">
                    <button type="button" class="ls-plain ls-remove">Remove</button>
                </div>
            </div>
            <button type="button" class="ls-plain" id="add-rate">Add size</button>
        </div>
        <div style="margin-top:16px;display:flex;gap:8px;">
            <button class="ls-save" type="submit">Save</button>
            <button type="button" class="ls-plain" id="ls-close">Cancel</button>
        </div>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('ls-modal');
    if (!modal) return;
    document.body.appendChild(modal);
    var open = document.getElementById('ls-open');
    var method = document.getElementById('pricing_method');
    var rows = document.getElementById('rate-rows');
    function toggle() {
        document.getElementById('rates-wrap').style.display = method.value === 'fixed' ? 'none' : '';
        document.getElementById('min-wrap').style.display = method.value === 'per_kg' ? '' : 'none';
    }
    if (open) open.addEventListener('click', function () { modal.classList.add('open'); });
    document.getElementById('ls-close').addEventListener('click', function () { modal.classList.remove('open'); });
    modal.addEventListener('click', function (event) { if (event.target === modal) modal.classList.remove('open'); });
    method.addEventListener('change', toggle);
    document.getElementById('add-rate').addEventListener('click', function () {
        var index = rows.querySelectorAll('.ls-rate').length;
        var row = document.createElement('div');
        row.className = 'ls-rate';
        row.innerHTML = '<input type="text" name="rates[' + index + '][name]" placeholder="Size or item type">'
            + '<input type="number" name="rates[' + index + '][price]" min="0" step="0.01" placeholder="Price">'
            + '<button type="button" class="ls-plain ls-remove">Remove</button>';
        rows.appendChild(row);
    });
    rows.addEventListener('click', function (event) {
        if (event.target.classList.contains('ls-remove') && rows.querySelectorAll('.ls-rate').length > 1) {
            event.target.closest('.ls-rate').remove();
        }
    });
    toggle();
})();
</script>
@endpush
