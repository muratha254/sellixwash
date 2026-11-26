@extends('layouts.fleet')

@section('title', 'Service Management')

@section('content')
@include('layouts.partials.page-header', [
    'title' => 'Service Management',
    'subtitle' => 'Add the services that appear in the POS lists',
    'backUrl' => route('dashboard'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Service Management'],
    ],
])

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="sx-box sx-items-card">
    <div class="sx-items-toolbar">
        <h3 class="sx-box-title" style="flex:none;margin:0;">Services</h3>
        @if($canCreate)
            <button type="button" class="btn sx-btn-aqua" id="ls-open"><i class="fa fa-plus"></i> Add Service</button>
        @endif
    </div>
    <div class="sx-box-body sx-items-body">
        <div class="table-responsive">
            <table class="table table-bordered sx-gold-table" width="100%">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Category</th>
                        <th>Pricing</th>
                        <th>Price</th>
                        <th>Min KG</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $service)
                        <tr class="{{ $service->is_active ? '' : 'text-muted' }}">
                            <td>
                                <strong>{{ $service->name }}</strong>
                                @if($service->description)
                                    <div class="text-muted">{{ $service->description }}</div>
                                @endif
                                <div class="text-muted">
                                    {{ $service->is_independent ? 'Independent' : 'Add-on' }}
                                    {{ $service->is_optional ? ' · Optional' : '' }}
                                    @unless($service->is_active)
                                        · <span class="sx-status-inactive">Inactive</span>
                                    @endunless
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
                                    <a class="btn btn-primary btn-xs" href="{{ route('laundry-services.edit', $service) }}">Edit</a>
                                    <form action="{{ route('laundry-services.deactivate', $service) }}" method="post" style="display:inline;">
                                        @csrf
                                        <button class="btn btn-default btn-xs" type="submit">{{ $service->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No services yet. Use Add Service to create the first one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canCreate)
<div class="modal fade" id="ls-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="post" action="{{ route('laundry-services.store') }}">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-plus"></i> Add Service</h4>
                </div>
                <div class="modal-body">
                    <p class="text-muted">This service is added to the matching POS dropdown. Orders already saved keep their old price.</p>
                    <div class="form-group">
                        <label class="sx-req" for="name">Service name *</label>
                        <input id="name" name="name" type="text" class="form-control" value="{{ old('name') }}" required placeholder="Normal Washing">
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="section">Category</label>
                                <select id="section" name="section" class="form-control">
                                    @foreach($sections as $key => $label)
                                        <option value="{{ $key }}" {{ old('section', 'washing') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="pricing_method">Pricing method</label>
                                <select id="pricing_method" name="pricing_method" class="form-control">
                                    @foreach($methods as $key => $label)
                                        <option value="{{ $key }}" {{ old('pricing_method', 'per_kg') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="price">Price</label>
                                <input id="price" name="price" type="number" class="form-control" min="0" step="0.01" value="{{ old('price', '0') }}" required>
                            </div>
                        </div>
                        <div class="col-sm-6" id="min-wrap">
                            <div class="form-group">
                                <label for="min_billable_weight">Minimum billable weight (KG)</label>
                                <input id="min_billable_weight" name="min_billable_weight" type="number" class="form-control" min="0" step="0.001" value="{{ old('min_billable_weight') }}">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-inline"><input type="checkbox" name="is_independent" value="1" {{ old('is_independent', '1') ? 'checked' : '' }}> Can be sold on its own</label>
                        <label class="checkbox-inline"><input type="checkbox" name="is_optional" value="1" {{ old('is_optional') ? 'checked' : '' }}> Optional</label>
                        <label class="checkbox-inline"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                    </div>
                    <div id="rates-wrap">
                        <label>Sizes and item types</label>
                        <p class="text-muted">Leave blank to use the price above. Add a row for a size such as Single, Double, or King.</p>
                        <div id="rate-rows">
                            <div class="row ls-rate" style="margin-bottom:8px;">
                                <div class="col-sm-6"><input type="text" class="form-control" name="rates[0][name]" value="{{ old('rates.0.name') }}" placeholder="Size or item type"></div>
                                <div class="col-sm-4"><input type="number" class="form-control" name="rates[0][price]" value="{{ old('rates.0.price') }}" min="0" step="0.01" placeholder="Price"></div>
                                <div class="col-sm-2"><button type="button" class="btn btn-default btn-sm ls-remove">Remove</button></div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-default btn-sm" id="add-rate">Add size</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success" type="submit">Save</button>
                    <button type="button" class="btn btn-warning" data-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('ls-modal');
    if (!modal || !window.jQuery) return;
    var $modal = window.jQuery(modal);
    document.body.appendChild(modal);
    var method = document.getElementById('pricing_method');
    var rows = document.getElementById('rate-rows');
    function toggle() {
        document.getElementById('rates-wrap').style.display = method.value === 'fixed' ? 'none' : '';
        document.getElementById('min-wrap').style.display = method.value === 'per_kg' ? '' : 'none';
    }
    document.getElementById('ls-open').addEventListener('click', function () { $modal.modal('show'); });
    method.addEventListener('change', toggle);
    document.getElementById('add-rate').addEventListener('click', function () {
        var index = rows.querySelectorAll('.ls-rate').length;
        var row = document.createElement('div');
        row.className = 'row ls-rate';
        row.style.marginBottom = '8px';
        row.innerHTML = '<div class="col-sm-6"><input type="text" class="form-control" name="rates[' + index + '][name]" placeholder="Size or item type"></div>'
            + '<div class="col-sm-4"><input type="number" class="form-control" name="rates[' + index + '][price]" min="0" step="0.01" placeholder="Price"></div>'
            + '<div class="col-sm-2"><button type="button" class="btn btn-default btn-sm ls-remove">Remove</button></div>';
        rows.appendChild(row);
    });
    rows.addEventListener('click', function (event) {
        if (event.target.classList.contains('ls-remove') && rows.querySelectorAll('.ls-rate').length > 1) {
            event.target.closest('.ls-rate').remove();
        }
    });
    toggle();
    @if($errors->any())
    $modal.modal('show');
    @endif
})();
</script>
@endpush
