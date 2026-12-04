@extends('layouts.fleet')

@section('title', 'POS')

@section('content')
@php
    $catalog = $grouped->flatten(1)->map(function ($service) {
        return [
            'id' => $service->id,
            'name' => $service->name,
            'section' => $service->section,
            'method' => $service->pricing_method,
            'method_label' => $service->methodLabel(),
            'price' => (float) $service->price,
            'min' => $service->min_billable_weight !== null ? (float) $service->min_billable_weight : null,
            'rates' => $service->rates->map(function ($rate) {
                return ['id' => $rate->id, 'name' => $rate->name, 'price' => (float) $rate->price];
            })->values(),
        ];
    })->values();
    $prefillCustomer = $prefillCustomer ?? null;
    $pickupId = $pickupId ?? null;
    $onlinePickup = $onlinePickup ?? null;
    $onlineNote = $onlinePickup ? trim('Online order: ' . ($onlinePickup->service_name ?: 'Laundry')) : '';
    $defaultCustomer = old('customer_id', optional($order)->customer_id ?? $prefillCustomer ?? optional($customers->firstWhere('is_walk_in', true))->id ?? optional($customers->first())->id);
    $deliveryDate = old('delivery_date', ($order && $order->due_date) ? $order->due_date->toDateString() : now()->toDateString());
@endphp
@include('layouts.partials.page-header', [
    'title' => $order ? 'Edit ' . $order->number : 'POS',
    'subtitle' => 'Customer, services, charges, and collection',
    'backUrl' => route('laundry-orders.index'),
    'headerAction' => [
        'url' => route('laundry-services.index'),
        'label' => 'Add service',
        'icon' => 'fa-plus',
    ],
])
<style>
    .lp-sheet { background: #fff; border: 1px solid #e6e8ee; border-radius: 10px; padding: 22px 22px 18px; }
    .lp-error { background: #fbeae7; color: #dd4b39; border-radius: 8px; padding: 8px 12px; margin-bottom: 12px; }
    .lp-field { display: grid; grid-template-columns: 170px minmax(220px, 460px); align-items: center; gap: 14px; margin-bottom: 14px; }
    .lp-field.wide { grid-template-columns: 170px minmax(220px, 1fr); }
    .lp-field label { margin: 0; font-weight: 600; color: #243038; }
    .lp-req { color: #dd4b39; }
    .lp-field input, .lp-field select, .lp-field textarea,
    .lp-table input, .lp-table select {
        width: 100%; height: 40px; border: 1px solid #e3e6ee; border-radius: 8px;
        background: #f5f7fb; padding: 0 12px; color: #333;
    }
    .lp-field textarea { height: auto; min-height: 72px; padding: 8px 12px; resize: vertical; }
    .lp-field input[readonly], .lp-table input[readonly] { color: #6b7280; }
    .lp-phone { grid-column: 2; margin: -8px 0 12px; color: #777; font-size: 12px; }
    .lp-h { margin: 4px 0 12px; font-size: 16px; font-weight: 700; color: #243038; }
    .lp-rule { border: 0; border-top: 1px solid #e6e8ee; margin: 6px 0 16px; }
    .lp-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .lp-table th { background: #f3f5f9; text-align: left; font-weight: 600; color: #374151; padding: 12px 10px; }
    .lp-table th:first-child { border-radius: 8px 0 0 8px; }
    .lp-table th:last-child { border-radius: 0 8px 8px 0; }
    .lp-table td { padding: 10px 8px 4px; vertical-align: top; }
    .lp-table .lp-rate { margin-top: 6px; }
    .lp-meta { color: #777; font-size: 12px; margin-top: 4px; }
    .lp-remove { border: 0; background: transparent; color: #dd4b39; font-size: 18px; line-height: 40px; padding: 0 6px; }
    .lp-add { text-align: center; padding: 8px 0 4px; }
    .lp-add button { border: 0; background: transparent; color: #1565C0; font-weight: 700; font-size: 15px; }
    .lp-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 0 36px; }
    .lp-actions { display: flex; gap: 10px; margin-top: 8px; }
    .lp-submit, .lp-reset { border-radius: 8px; min-width: 96px; height: 38px; font-weight: 700; padding: 0 16px; }
    .lp-submit { border: 0; background: #1565C0; color: #fff; }
    .lp-submit:disabled { opacity: .5; }
    .lp-reset { border: 1px solid #d0d5dd; background: #fff; color: #333; }
    .lp-links { margin: -4px 0 14px; font-size: 12px; }
    .lp-online { margin: 0 0 16px; padding: 12px 14px; border: 1px solid #B2EBF2; border-left: 3px solid #00BCD4; border-radius: 8px; background: #E0F7FA; }
    .lp-online strong { display: block; margin-bottom: 4px; }
    .lp-online p { margin: 6px 0 0; color: #6b7280; }
    .lp-links a { color: #1565C0; font-weight: 700; }
    @media (max-width: 800px) {
        .lp-field, .lp-field.wide, .lp-pair { grid-template-columns: 1fr; gap: 6px; }
        .lp-phone { grid-column: 1; }
        .lp-table { display: block; overflow-x: auto; }
    }
</style>
<div class="lp">
    @if($errors->any())<div class="lp-error">{{ $errors->first() }}</div>@endif
    <form id="lp-form" method="post" action="{{ $order ? route('laundry-orders.update', $order) : route('laundry-pos.store') }}">
        @csrf
        @if($order) @method('PUT') @endif
        @unless($order)
            <input type="hidden" name="client_token" id="lp-token" value="">
            @if($pickupId)
                <input type="hidden" name="pickup_id" value="{{ $pickupId }}">
            @endif
        @endunless
        <div class="lp-sheet">
            <div class="lp-links"><a href="{{ route('laundry-orders.index') }}">Open orders</a></div>
            @if($onlinePickup)
                <div class="lp-online">
                    <strong>Online order · {{ $onlinePickup->service_name ?: 'Laundry' }}</strong>
                    <div>{{ $onlinePickup->kindLabel() }} · {{ optional($onlinePickup->pickup_date)->format('d M Y') }}</div>
                    @if($onlinePickup->address)<div>{{ $onlinePickup->address }}</div>@endif
                    <p>Enter the item details below to bill this customer. Saving marks the items as received.</p>
                </div>
            @endif
            <div class="lp-field">
                <label for="lp-customer">Customer <span class="lp-req">*</span></label>
                <select id="lp-customer" name="customer_id" required>
                    <option value="">-Select-</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" data-phone="{{ $customer->mobile ?: $customer->phone }}" {{ (string) $defaultCustomer === (string) $customer->id ? 'selected' : '' }}>
                            {{ $customer->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="lp-phone" id="lp-phone"></div>
            <div class="lp-field">
                <label for="lp-service">Service <span class="lp-req">*</span></label>
                <select id="lp-service">
                    <option value="">-Select-</option>
                    @foreach($sections as $key => $label)
                        @php $services = $grouped[$key] ?? collect(); @endphp
                        @if($services->isNotEmpty())
                            <optgroup label="{{ $label }}">
                                @foreach($services as $service)
                                    @php
                                        $ratePrices = $service->pricing_method === 'fixed'
                                            ? collect()
                                            : $service->rates->map(function ($rate) { return (float) $rate->price; });
                                        if ($ratePrices->isNotEmpty()) {
                                            $low = $ratePrices->min();
                                            $high = $ratePrices->max();
                                            $priceText = $currencySymbol . ' ' . number_format($low, 2) . (abs($low - $high) < 0.001 ? '' : ' to ' . number_format($high, 2));
                                        } else {
                                            $suffix = $service->pricing_method === 'per_kg' ? ' / KG' : ($service->pricing_method === 'per_item' ? ' each' : '');
                                            $priceText = $currencySymbol . ' ' . number_format((float) $service->price, 2) . $suffix;
                                        }
                                    @endphp
                                    <option value="{{ $service->id }}">{{ $service->name }} · {{ $service->methodLabel() }} · {{ $priceText }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </div>
            @if($catalog->isEmpty())
                <p class="lp-meta">No active services. <a href="{{ route('laundry-services.index') }}">Add a service</a>.</p>
            @endif

            <h2 class="lp-h">Order Details <span class="lp-req">*</span></h2>
            <table class="lp-table">
                <thead>
                    <tr>
                        <th style="width:42%">Product <span class="lp-req">*</span></th>
                        <th style="width:16%">Quantity <span class="lp-req">*</span></th>
                        <th style="width:18%">Unit Price</th>
                        <th style="width:18%">Amount</th>
                        <th style="width:6%"></th>
                    </tr>
                </thead>
                <tbody id="lp-lines"></tbody>
            </table>
            <div class="lp-add">
                <button type="button" id="lp-add-row"><i class="fa fa-plus"></i> Add New</button>
            </div>
            <div id="lp-payload"></div>

            <hr class="lp-rule">
            <h2 class="lp-h">Charges</h2>
            <div class="lp-field">
                <label for="lp-sub">Subtotal</label>
                <input id="lp-sub" value="0.00" readonly>
            </div>
            <div class="lp-field">
                <label for="lp-tax">Tax Amount</label>
                <input id="lp-tax" value="0.00" readonly>
            </div>
            <div class="lp-field">
                <label for="lp-discount">Discount ({{ $currencySymbol }})</label>
                <input id="lp-discount" name="discount" type="number" min="0" step="0.01" value="{{ old('discount', $order->discount_amount ?? 0) }}">
            </div>
            <div class="lp-field">
                <label for="lp-total">Total Amount</label>
                <input id="lp-total" value="0.00" readonly>
            </div>

            <hr class="lp-rule">
            <h2 class="lp-h">Pickup &amp; Delivery</h2>
            <div class="lp-pair">
                <div class="lp-field">
                    <label for="lp-delivery">Collection date</label>
                    <input id="lp-delivery" type="date" name="delivery_date" value="{{ $deliveryDate }}">
                </div>
                <div class="lp-field">
                    <label for="lp-staff">Staff</label>
                    <select id="lp-staff" name="staff_id">
                        <option value="">{{ auth()->user()->name }}</option>
                        @foreach($staff as $person)
                            <option value="{{ $person->id }}" {{ (string) old('staff_id', optional($order)->user_id) === (string) $person->id ? 'selected' : '' }}>{{ $person->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lp-field">
                    <label for="lp-name">Name</label>
                    <input id="lp-name" name="garment_name" value="{{ old('garment_name', $notes['garment_name'] ?? '') }}" placeholder="Guest">
                </div>
                <div class="lp-field">
                    <label for="lp-shelf">Shelf</label>
                    <input id="lp-shelf" name="shelf" value="{{ old('shelf', $notes['shelf'] ?? '') }}" placeholder="A12">
                </div>
                @if($order)
                    <div class="lp-field">
                        <label>Already paid</label>
                        <input type="text" value="{{ $currencySymbol }} {{ number_format((float) $order->paid_amount, 2) }}" readonly>
                    </div>
                @else
                    <div class="lp-field">
                        <label for="lp-mode">Payment</label>
                        <select id="lp-mode" name="payment_mode">
                            <option value="unpaid">Unpaid</option>
                            <option value="partial">Partial</option>
                            <option value="full">Full payment</option>
                        </select>
                    </div>
                    <div class="lp-field">
                        <label for="lp-method">Method</label>
                        <select id="lp-method" name="payment_method">
                            @foreach($methods as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lp-field" id="lp-amount-wrap" style="display:none;">
                        <label for="lp-amount">Amount</label>
                        <input id="lp-amount" name="payment_amount" type="number" min="0" step="0.01" value="0">
                    </div>
                @endif
            </div>
            <div class="lp-field wide">
                <label for="lp-note">Special note</label>
                <textarea id="lp-note" name="note" placeholder="Add a note for this order">{{ old('note', ($notes['note'] ?? '') !== '' ? $notes['note'] : $onlineNote) }}</textarea>
            </div>
            <div class="lp-field wide">
                <label for="lp-instructions">Instructions</label>
                <input id="lp-instructions" name="instructions" value="{{ old('instructions', $notes['instructions'] ?? '') }}" placeholder="Handle with care">
            </div>

            <div class="lp-actions">
                <button type="submit" class="lp-submit" formnovalidate {{ $canOperate ? '' : 'disabled' }}>{{ $order ? 'Update' : 'Submit' }}</button>
                <button type="button" class="lp-reset" id="lp-clear">Reset</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var money = @json($currencySymbol);
    var catalog = @json($catalog);
    var sectionOrder = @json(array_keys($sections));
    var sectionLabels = @json($sections);
    var byId = {};
    catalog.forEach(function (service) { byId[service.id] = service; });
    var cart = [];
    var lines = document.getElementById('lp-lines');
    var tokenKey = 'laundry-pos-token';
    var tokenField = document.getElementById('lp-token');
    if (tokenField) {
        var token = sessionStorage.getItem(tokenKey);
        if (!token) {
            token = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2);
            sessionStorage.setItem(tokenKey, token);
        }
        tokenField.value = token;
    }

    function fmt(n) { return Number(n || 0).toFixed(2); }
    function esc(value) {
        return String(value == null ? '' : value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }
    function priceLabel(service) {
        var rates = service.method === 'fixed' ? [] : (service.rates || []);
        if (rates.length) {
            var low = Number(rates[0].price);
            var high = low;
            rates.forEach(function (rate) {
                var price = Number(rate.price);
                if (price < low) low = price;
                if (price > high) high = price;
            });
            return money + ' ' + fmt(low) + (Math.abs(low - high) < 0.001 ? '' : ' to ' + fmt(high));
        }
        var suffix = service.method === 'per_kg' ? ' / KG' : (service.method === 'per_item' ? ' each' : '');
        return money + ' ' + fmt(service.price) + suffix;
    }
    function productOptions(selected) {
        var html = '<option value="">-Select-</option>';
        sectionOrder.forEach(function (key) {
            var items = catalog.filter(function (service) { return service.section === key; });
            if (!items.length) return;
            html += '<optgroup label="' + esc(sectionLabels[key] || key) + '">';
            items.forEach(function (service) {
                html += '<option value="' + service.id + '"' + (String(selected) === String(service.id) ? ' selected' : '') + '>' + esc(service.name + ' · ' + priceLabel(service)) + '</option>';
            });
            html += '</optgroup>';
        });
        return html;
    }
    function rateOptions(service, selected) {
        if (!service || !service.rates.length || service.method === 'fixed') return '';
        return service.rates.map(function (rate) {
            return '<option value="' + rate.id + '"' + (String(selected) === String(rate.id) ? ' selected' : '') + '>' + esc(rate.name) + ' · ' + money + ' ' + fmt(rate.price) + '</option>';
        }).join('');
    }
    function qtyText(line) {
        var n = Number(line.measure);
        return Math.abs(n - Math.round(n)) < 0.0001 ? String(Math.round(n)) : n.toFixed(3).replace(/0+$/, '').replace(/\.$/, '');
    }
    function retotal(line) {
        var service = byId[line.service_id];
        var measure = Number(line.measure);
        if (line.method === 'per_kg' && service && service.min && measure > 0 && measure < service.min) {
            measure = service.min;
            line.measure = measure;
        }
        line.total = measure * Number(line.price);
    }
    function grandParts() {
        var sub = cart.reduce(function (sum, line) {
            return line.service_id ? sum + Number(line.total) : sum;
        }, 0);
        var discount = Math.min(sub, Number(document.getElementById('lp-discount').value) || 0);
        return { sub: sub, discount: discount, total: Math.max(0, sub - discount) };
    }
    function blankLine() {
        return { service_id: '', rate_id: '', name: '', method: '', method_label: '', measure: 1, unit: 'pcs', price: 0, total: 0 };
    }
    function lineFromService(service, rateId, measure) {
        var rate = null;
        if (service.rates.length && service.method !== 'fixed') {
            rate = service.rates.filter(function (item) { return String(item.id) === String(rateId); })[0] || service.rates[0];
        }
        var price = rate ? rate.price : service.price;
        var qty = service.method === 'fixed' ? 1 : (measure > 0 ? measure : (service.method === 'per_kg' ? (service.min || 1) : 1));
        if (service.method !== 'per_kg' && service.method !== 'fixed') qty = Math.max(1, Math.round(qty));
        var line = {
            service_id: service.id,
            rate_id: rate ? rate.id : '',
            name: rate ? service.name + ' - ' + rate.name : service.name,
            method: service.method,
            method_label: service.method_label,
            measure: qty,
            unit: service.method === 'per_kg' ? 'kg' : (service.method === 'fixed' ? 'order' : 'pcs'),
            price: price,
            total: 0
        };
        retotal(line);
        return line;
    }
    function paint() {
        if (!cart.length) {
            lines.innerHTML = '';
        } else {
            lines.innerHTML = cart.map(function (line, index) {
                var service = byId[line.service_id];
                var rates = rateOptions(service, line.rate_id);
                var qty = line.method === 'fixed'
                    ? '<input type="text" value="1" readonly>'
                    : '<input type="number" data-qty="' + index + '" min="0" step="' + (line.method === 'per_kg' ? '0.001' : '1') + '" value="' + esc(line.service_id ? qtyText(line) : line.measure) + '"' + (line.service_id ? '' : ' disabled') + '>';
                return '<tr><td><select data-product="' + index + '">' + productOptions(line.service_id) + '</select>'
                    + (rates ? '<select class="lp-rate" data-rate="' + index + '">' + rates + '</select>' : '')
                    + (line.method_label ? '<div class="lp-meta">' + esc(line.method_label) + (service && service.min && line.method === 'per_kg' ? ' · minimum ' + service.min + ' KG' : '') + '</div>' : '')
                    + '</td><td>' + qty + '</td><td><input value="' + (line.service_id ? esc(money + ' ' + fmt(line.price)) : '0.00') + '" readonly></td><td><input class="lp-line-total" value="' + (line.service_id ? esc(money + ' ' + fmt(line.total)) : '0.00') + '" readonly></td><td><button type="button" class="lp-remove" data-remove="' + index + '" title="Remove">&times;</button></td></tr>';
            }).join('');
        }
        var parts = grandParts();
        document.getElementById('lp-sub').value = fmt(parts.sub);
        document.getElementById('lp-tax').value = '0.00';
        document.getElementById('lp-total').value = fmt(parts.total);
        var modeEl = document.getElementById('lp-mode');
        var amount = document.getElementById('lp-amount');
        var amountWrap = document.getElementById('lp-amount-wrap');
        if (modeEl && amount) {
            if (modeEl.value === 'full') { amount.value = parts.total.toFixed(2); amount.readOnly = true; }
            else if (modeEl.value === 'unpaid') { amount.value = '0'; amount.readOnly = true; }
            else { amount.readOnly = false; }
            if (amountWrap) amountWrap.style.display = modeEl.value === 'partial' ? '' : 'none';
        }
        var option = document.getElementById('lp-customer').selectedOptions[0];
        document.getElementById('lp-phone').textContent = option && option.getAttribute('data-phone') ? option.getAttribute('data-phone') : '';
    }
    function pushLine(line) {
        if (line.method === 'fixed') {
            var existingFixed = cart.filter(function (item) { return String(item.service_id) === String(line.service_id); })[0];
            if (existingFixed) return;
        }
        var match = cart.filter(function (item) {
            return String(item.service_id) === String(line.service_id) && String(item.rate_id || '') === String(line.rate_id || '');
        })[0];
        if (match) {
            match.measure = Number(match.measure) + Number(line.measure);
            retotal(match);
            return;
        }
        var empty = cart.filter(function (item) { return !item.service_id; })[0];
        if (empty) {
            var index = cart.indexOf(empty);
            cart[index] = line;
            return;
        }
        cart.push(line);
    }
    function applyQty(line, raw) {
        var next = Number(raw);
        if (line.method !== 'per_kg') next = Math.round(next);
        if (!raw || isNaN(next) || next <= 0) return false;
        line.measure = next;
        retotal(line);
        return true;
    }
    document.getElementById('lp-service').addEventListener('change', function () {
        var service = byId[this.value];
        if (!service) return;
        pushLine(lineFromService(service, '', service.method === 'per_kg' ? (service.min || 1) : 1));
        paint();
    });
    document.getElementById('lp-add-row').addEventListener('click', function () {
        cart.push(blankLine());
        paint();
        var selects = lines.querySelectorAll('[data-product]');
        if (selects.length) selects[selects.length - 1].focus();
    });
    lines.addEventListener('change', function (event) {
        var product = event.target.closest('[data-product]');
        if (product) {
            var index = Number(product.getAttribute('data-product'));
            var service = byId[product.value];
            if (!service) {
                cart[index] = blankLine();
                paint();
                return;
            }
            if (service.method === 'fixed' && cart.some(function (item, i) { return i !== index && String(item.service_id) === String(service.id); })) {
                showError('That fixed service is already on the order.');
                paint();
                return;
            }
            cart[index] = lineFromService(service, '', service.method === 'per_kg' ? (service.min || 1) : 1);
            paint();
            return;
        }
        var rate = event.target.closest('[data-rate]');
        if (rate) {
            var rateIndex = Number(rate.getAttribute('data-rate'));
            var current = cart[rateIndex];
            var currentService = byId[current.service_id];
            if (currentService) cart[rateIndex] = lineFromService(currentService, rate.value, current.measure);
            paint();
            return;
        }
        var field = event.target.closest('[data-qty]');
        if (!field) return;
        var qtyIndex = Number(field.getAttribute('data-qty'));
        var qtyLine = cart[qtyIndex];
        if (!qtyLine || !applyQty(qtyLine, field.value)) cart.splice(qtyIndex, 1);
        paint();
    });
    lines.addEventListener('input', function (event) {
        var field = event.target.closest('[data-qty]');
        if (!field) return;
        var line = cart[Number(field.getAttribute('data-qty'))];
        if (!line || !applyQty(line, field.value)) return;
        var row = field.closest('tr');
        var totalCell = row ? row.querySelector('.lp-line-total') : null;
        if (totalCell) totalCell.value = fmt(line.total);
        var parts = grandParts();
        document.getElementById('lp-sub').value = fmt(parts.sub);
        document.getElementById('lp-total').value = fmt(parts.total);
        var modeEl = document.getElementById('lp-mode');
        var amount = document.getElementById('lp-amount');
        if (modeEl && amount && modeEl.value === 'full') amount.value = parts.total.toFixed(2);
    });
    lines.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.closest('[data-qty]')) event.preventDefault();
    });
    lines.addEventListener('click', function (event) {
        var removeBtn = event.target.closest('[data-remove]');
        if (!removeBtn) return;
        cart.splice(Number(removeBtn.getAttribute('data-remove')), 1);
        paint();
    });
    document.getElementById('lp-clear').addEventListener('click', function () {
        cart = [];
        document.getElementById('lp-discount').value = '0';
        var modeEl = document.getElementById('lp-mode');
        if (modeEl) modeEl.value = 'unpaid';
        var service = document.getElementById('lp-service');
        if (service) service.value = '';
        paint();
    });
    ['lp-discount', 'lp-mode'].forEach(function (id) {
        var field = document.getElementById(id);
        if (!field) return;
        field.addEventListener('input', paint);
        field.addEventListener('change', paint);
    });
    document.getElementById('lp-customer').addEventListener('change', paint);
    function showError(message) {
        var existing = document.querySelector('.lp-error');
        if (!existing) {
            existing = document.createElement('div');
            existing.className = 'lp-error';
            document.querySelector('.lp').insertBefore(existing, document.querySelector('.lp form'));
        }
        existing.textContent = message;
    }
    document.getElementById('lp-form').addEventListener('submit', function (event) {
        cart = cart.filter(function (line) { return line.service_id; });
        if (!cart.length) {
            event.preventDefault();
            showError('Add a service first.');
            paint();
            return;
        }
        var box = document.getElementById('lp-payload');
        box.innerHTML = '';
        cart.forEach(function (line, index) {
            [['service_id', line.service_id], ['rate_id', line.rate_id], ['quantity', line.measure]].forEach(function (pair) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'lines[' + index + '][' + pair[0] + ']';
                input.value = pair[1] == null ? '' : pair[1];
                box.appendChild(input);
            });
        });
        if (tokenField) sessionStorage.removeItem(tokenKey);
        if (event.submitter) event.submitter.textContent = 'Saving...';
    });
    @json($cartLines ?? []).forEach(function (line) { cart.push(line); });
    paint();
})();
</script>
@endpush
