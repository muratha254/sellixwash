@extends('layouts.fleet')

@section('title', 'Pickup & Delivery')

@section('content')
@include('layouts.partials.page-header', [
    'title' => 'Pickup & Delivery',
    'subtitle' => 'Schedule customer pickups and deliveries',
    'backUrl' => route('dashboard'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Pickup & Delivery'],
    ],
])

<style>
    .pk-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 2px rgba(0, 0, 0, .04); overflow: hidden; }
    .pk-card-head { padding: 16px 18px 0; }
    .pk-card-head h3 { margin: 0 0 12px; font-size: 16px; font-weight: 600; color: #333; }
    .pk-schedule { display: flex; gap: 8px; align-items: center; padding-bottom: 14px; }
    .pk-schedule select { flex: 1; height: 36px; }
    .pk-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; padding: 12px 18px; border-top: 1px solid #eef0f3; background: #fafbfc; }
    .pk-field { display: flex; flex-direction: column; min-width: 170px; }
    .pk-field.search { margin-left: auto; min-width: 240px; }
    .pk-field label { margin: 0 0 4px; color: #6b7280; font-size: 12px; font-weight: 600; }
    .pk-field .form-control { height: 36px; }
    .pk-list { padding: 4px 18px 8px; }
    .pk-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 2px; border-bottom: 1px solid #eef0f3; }
    .pk-row:last-child { border-bottom: 0; }
    .pk-name { margin: 0; font-size: 15px; font-weight: 700; color: #1565C0; letter-spacing: .2px; text-transform: uppercase; }
    .pk-meta { margin: 3px 0 0; color: #6b7280; font-size: 13px; line-height: 1.45; }
    .pk-pill { display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; text-transform: capitalize; }
    .pk-pill.pending { background: #fff4e5; color: #b7791f; }
    .pk-pill.picked { background: #e8f4fb; color: #2b6f93; }
    .pk-pill.delivered, .pk-pill.converted { background: #e8f7ee; color: #1e7a43; }
    .pk-pill.cancelled { background: #f3f4f6; color: #6b7280; }
    .pk-actions { display: flex; align-items: center; gap: 8px; flex: none; }
    .pk-actions form { margin: 0; }
    .pk-actions .btn { min-width: 72px; }
    .pk-empty { margin: 0; padding: 28px 18px 32px; color: #6b7280; text-align: center; }
    .pk-pop { position: fixed; top: 0; right: 0; bottom: 0; left: 230px; z-index: 10050; background: rgba(17, 24, 39, .45); display: flex; align-items: center; justify-content: center; padding: 24px 16px; overflow: auto; }
    .pk-pop[hidden] { display: none !important; }
    .pk-dialog { width: min(520px, 100%); margin: auto; background: #fff; border-radius: 8px; border-top: 3px solid #1565C0; box-shadow: 0 16px 40px rgba(0, 0, 0, .28); padding: 16px 18px 18px; }
    .pk-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
    .pk-head h3 { margin: 0; font-size: 18px; }
    .pk-dialog label { display: block; margin: 8px 0 4px; color: #666; font-size: 12px; font-weight: 700; }
    .pk-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
    body:has(.fleet-sidebar.collapsed) .pk-pop,
    body:has(.fleet-main.expanded) .pk-pop { left: 0; }
    @media (max-width: 768px) { .pk-pop { left: 0; } .pk-field.search { margin-left: 0; } .pk-row { align-items: flex-start; flex-direction: column; } }
</style>

<div class="pk-card">
    <div class="pk-card-head">
        <h3>Pickup & Delivery</h3>
        <div class="pk-schedule">
            <select id="pk-customer-pick" class="form-control" aria-label="Customer">
                <option value="">Customer</option>
                @foreach($customers as $customer)
                    @php $phone = $customer->mobile ?: $customer->phone; @endphp
                    <option value="{{ $customer->id }}" data-phone="{{ $phone }}" data-address="{{ $customer->address }}">
                        {{ $customer->name }}@if($phone) ({{ $phone }})@endif
                    </option>
                @endforeach
            </select>
            @if($canOperate)
                <button type="button" class="btn btn-primary" id="pk-open">Schedule Pickup</button>
            @endif
        </div>
    </div>

        <form method="get" action="{{ route('laundry-pickups.index') }}" class="pk-filters">
            <div class="pk-field">
                <label for="pk-month">Month</label>
                <select id="pk-month" name="month" class="form-control" onchange="this.form.submit()">
                    <option value="all" @if($month === 'all') selected @endif>All months</option>
                    @foreach($months as $value => $label)
                        <option value="{{ $value }}" @if($month === $value) selected @endif>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pk-field">
                <label for="pk-status">Status</label>
                <select id="pk-status" name="status" class="form-control" onchange="this.form.submit()">
                    <option value="all" @if($status === 'all') selected @endif>All statuses</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @if($status === $value) selected @endif>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pk-field search">
                <label for="pk-q" class="sr-only">Search pickups</label>
                <input id="pk-q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search pickups">
            </div>
        </form>

        <div class="pk-list">
        @forelse($pickups as $pickup)
            @php
                $customer = $pickup->customer;
                $phone = $pickup->phone ?: optional($customer)->mobile ?: optional($customer)->phone;
                $code = optional($customer)->customer_code;
            @endphp
            <article class="pk-row">
                <div>
                    <h4 class="pk-name">{{ optional($customer)->name ?: 'Customer' }}</h4>
                    <p class="pk-meta">
                        {{ optional($pickup->pickup_date)->format('Y-m-d') }}
                        <span class="pk-pill {{ $pickup->status }}">{{ $pickup->statusLabel() }}</span>
                        @if($pickup->kind === \App\Models\LaundryPickup::KIND_DELIVERY) · Delivery @endif
                    </p>
                    <p class="pk-meta">Store: {{ optional($pickup->branch)->name ?: 'Store' }}@if($code) ({{ $code }})@endif</p>
                    @if($phone)
                        <p class="pk-meta"><i class="fa fa-phone"></i> {{ $phone }}</p>
                    @endif
                    @if($pickup->service_name)
                        <p class="pk-meta">{{ $pickup->service_name }}</p>
                    @endif
                    @if($pickup->address)
                        <p class="pk-meta">{{ $pickup->address }}</p>
                    @endif
                    @if($pickup->latitude && $pickup->longitude)
                        <p class="pk-meta"><a href="https://www.google.com/maps?q={{ $pickup->latitude }},{{ $pickup->longitude }}" target="_blank" rel="noopener">Open pinned location</a></p>
                    @endif
                </div>
                <div class="pk-actions">
                    @if($canOperate)
                        <button type="button" class="btn btn-default btn-sm" data-pk-edit
                            data-url="{{ route('laundry-pickups.update', $pickup) }}"
                            data-customer="{{ $pickup->customer_id }}"
                            data-date="{{ optional($pickup->pickup_date)->format('Y-m-d') }}"
                            data-kind="{{ $pickup->kind }}"
                            data-status="{{ $pickup->status }}"
                            data-phone="{{ $pickup->phone }}"
                            data-address="{{ $pickup->address }}"
                            data-notes="{{ $pickup->notes }}">Edit</button>
                        <form method="post" action="{{ route('laundry-pickups.destroy', $pickup) }}" onsubmit="return confirm('Delete this pickup?');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="month" value="{{ $month }}">
                            <input type="hidden" name="status" value="{{ $status }}">
                            <input type="hidden" name="q" value="{{ $search }}">
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                        @if(! $pickup->sale_id && $pickup->status !== \App\Models\LaundryPickup::STATUS_CANCELLED)
                            <a class="btn btn-primary btn-sm" href="{{ route('laundry-pos.index', ['pickup' => $pickup->id]) }}">Convert to POS</a>
                        @endif
                    @endif
                    @if($pickup->sale_id)
                        <a class="btn btn-default btn-sm" href="{{ route('laundry-orders.show', $pickup->sale_id) }}">View order</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="pk-empty">No pickups for this filter.</p>
        @endforelse
        </div>
</div>

@if($canOperate)
    <div class="pk-pop" id="pk-pop" @if(! $errors->any()) hidden @endif>
        <form class="pk-dialog" id="pk-form" method="post" action="{{ route('laundry-pickups.store') }}">
            @csrf
            <input type="hidden" name="_method" id="pk-method" value="POST">
            <input type="hidden" name="month" value="{{ $month }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="q" value="{{ $search }}">
            <div class="pk-head">
                <h3 id="pk-title">Schedule Pickup</h3>
                <button type="button" class="btn btn-default btn-sm" data-pk-close>Close</button>
            </div>
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            <label for="pk-customer">Customer</label>
            <select id="pk-customer" name="customer_id" class="form-control" required>
                <option value="">Customer</option>
                @foreach($customers as $customer)
                    @php $phone = $customer->mobile ?: $customer->phone; @endphp
                    <option value="{{ $customer->id }}" data-phone="{{ $phone }}" data-address="{{ $customer->address }}" @if((string) old('customer_id') === (string) $customer->id) selected @endif>
                        {{ $customer->name }}@if($phone) ({{ $phone }})@endif
                    </option>
                @endforeach
            </select>
            <label for="pk-date">Date</label>
            <input id="pk-date" type="date" name="pickup_date" class="form-control" value="{{ old('pickup_date', now()->toDateString()) }}" required>
            <label for="pk-kind">Type</label>
            <select id="pk-kind" name="kind" class="form-control">
                @foreach($kinds as $value => $label)
                    <option value="{{ $value }}" @if(old('kind', 'pickup') === $value) selected @endif>{{ $label }}</option>
                @endforeach
            </select>
            <div id="pk-status-wrap" @if(! old('status')) hidden @endif>
                <label for="pk-edit-status">Status</label>
                <select id="pk-edit-status" name="status" class="form-control">
                    @foreach($statuses as $value => $label)
                        @if($value !== \App\Models\LaundryPickup::STATUS_CONVERTED)
                            <option value="{{ $value }}" @if(old('status') === $value) selected @endif>{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <label for="pk-phone">Phone</label>
            <input id="pk-phone" name="phone" class="form-control" value="{{ old('phone') }}">
            <label for="pk-address">Address</label>
            <input id="pk-address" name="address" class="form-control" value="{{ old('address') }}">
            <label for="pk-notes">Notes</label>
            <textarea id="pk-notes" name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
            <div class="pk-foot">
                <button type="button" class="btn btn-default" data-pk-close>Cancel</button>
                <button class="btn btn-primary" type="submit" id="pk-save">Schedule Pickup</button>
            </div>
        </form>
    </div>
    <script>
        (function () {
            var pop = document.getElementById('pk-pop');
            var open = document.getElementById('pk-open');
            var form = document.getElementById('pk-form');
            var picker = document.getElementById('pk-customer-pick');
            if (!pop || !form || !open) return;
            document.body.appendChild(pop);
            var storeUrl = @json(route('laundry-pickups.store'));
            var customer = document.getElementById('pk-customer');
            var statusWrap = document.getElementById('pk-status-wrap');
            var method = document.getElementById('pk-method');

            function selectedPhone(select) {
                var option = select.options[select.selectedIndex];
                return option ? { phone: option.getAttribute('data-phone') || '', address: option.getAttribute('data-address') || '' } : { phone: '', address: '' };
            }

            function openCreate() {
                form.action = storeUrl;
                method.value = 'POST';
                document.getElementById('pk-title').textContent = 'Schedule Pickup';
                document.getElementById('pk-save').textContent = 'Schedule Pickup';
                statusWrap.hidden = true;
                document.getElementById('pk-edit-status').disabled = true;
                if (picker && picker.value) customer.value = picker.value;
                var details = selectedPhone(customer);
                document.getElementById('pk-phone').value = details.phone;
                document.getElementById('pk-address').value = details.address;
                document.getElementById('pk-date').value = @json(now()->toDateString());
                document.getElementById('pk-kind').value = 'pickup';
                document.getElementById('pk-notes').value = '';
                pop.hidden = false;
            }

            open.addEventListener('click', openCreate);
            customer.addEventListener('change', function () {
                var details = selectedPhone(customer);
                document.getElementById('pk-phone').value = details.phone;
                document.getElementById('pk-address').value = details.address;
            });
            pop.addEventListener('click', function (event) {
                if (event.target === pop || event.target.hasAttribute('data-pk-close')) pop.hidden = true;
            });
            document.querySelectorAll('[data-pk-edit]').forEach(function (button) {
                button.addEventListener('click', function () {
                    form.action = button.getAttribute('data-url');
                    method.value = 'PUT';
                    document.getElementById('pk-title').textContent = 'Edit Pickup';
                    document.getElementById('pk-save').textContent = 'Save';
                    statusWrap.hidden = false;
                    document.getElementById('pk-edit-status').disabled = false;
                    customer.value = button.getAttribute('data-customer') || '';
                    document.getElementById('pk-date').value = button.getAttribute('data-date') || '';
                    document.getElementById('pk-kind').value = button.getAttribute('data-kind') || 'pickup';
                    document.getElementById('pk-edit-status').value = button.getAttribute('data-status') || 'pending';
                    document.getElementById('pk-phone').value = button.getAttribute('data-phone') || '';
                    document.getElementById('pk-address').value = button.getAttribute('data-address') || '';
                    document.getElementById('pk-notes').value = button.getAttribute('data-notes') || '';
                    pop.hidden = false;
                });
            });
        })();
    </script>
@endif
@endsection
