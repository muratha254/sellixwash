@extends('portal.layout')

@section('title', $companyName . ' | My laundry')

@section('content')
@if(!$customer)
    <div class="pt-gate">
        <div class="pt-login">
            <div class="pt-card">
                <h1 class="pt-name">{{ $companyName }}</h1>
                @if(session('error'))
                    <div class="pt-error">{{ session('error') }}</div>
                @endif
                @if(!empty($portalShared))
                    <h2>Customer sign in</h2>
                    <p class="pt-meta">Scan the QR code from your laundry. This page is not tied to one shop.</p>
                    <form method="post" action="{{ $portal['login'] ?? route('portal.login') }}">
                        @csrf
                        <label for="phone">Mobile number</label>
                        <input id="phone" name="phone" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" required>
                        <label for="pin">PIN</label>
                        <input id="pin" name="pin" inputmode="numeric" autocomplete="current-password" maxlength="4" required>
                        <button class="pt-go" type="submit">Open my laundry</button>
                    </form>
                @elseif(!empty($showRegister))
                    <h2>Create account</h2>
                    <p class="pt-meta">Set your name, mobile number, and a 4-digit PIN for {{ $companyName }}.</p>
                    <form method="post" action="{{ $portal['register'] }}">
                        @csrf
                        <input type="hidden" name="form" value="register">
                        <label for="name">Your name</label>
                        <input id="name" name="name" autocomplete="name" value="{{ old('name') }}" required>
                        <label for="phone">Mobile number</label>
                        <input id="phone" name="phone" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" required>
                        <label for="pin">PIN</label>
                        <input id="pin" name="pin" inputmode="numeric" autocomplete="new-password" maxlength="4" required>
                        <label for="pin_confirmation">Confirm PIN</label>
                        <input id="pin_confirmation" name="pin_confirmation" inputmode="numeric" autocomplete="new-password" maxlength="4" required>
                        <button class="pt-go" type="submit">Create account</button>
                    </form>
                    <p class="pt-switch"><a href="{{ $portal['home'] }}">Already have an account? Sign in</a></p>
                    <h2 class="pt-sr">Customer sign in</h2>
                @else
                    <h2>Customer sign in</h2>
                    <p class="pt-meta">Use the mobile number and 4-digit PIN for {{ $companyName }}.</p>
                    <form method="post" action="{{ $portal['login'] ?? route('portal.login') }}">
                        @csrf
                        <label for="phone">Mobile number</label>
                        <input id="phone" name="phone" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" required>
                        <label for="pin">PIN</label>
                        <input id="pin" name="pin" inputmode="numeric" autocomplete="current-password" maxlength="4" required>
                        <button class="pt-go" type="submit">Open my laundry</button>
                    </form>
                    <p class="pt-switch"><a href="{{ $portal['home'] }}?account=new">New here? Create account</a></p>
                @endif
                <button type="button" class="pt-install" data-pwa-install hidden>Install App</button>
                <p class="pt-meta">Sign in, then tap Install App. On iPhone use Share, then Add to Home Screen.</p>
            </div>
        </div>
    </div>
@else
    @php
        $first = trim(strtok($customer->name, ' ')) ?: $customer->name;
        $money = $currencySymbol ?? 'KSh';
        $tiles = $bookServices ?? ['Dry Cleaning', 'Ironing', 'Duvet Cleaning', 'Shoe Cleaning'];
    @endphp
    <div class="fleet-wrapper">
        <aside class="fleet-sidebar laundry-sidebar" id="fleet-sidebar">
            <div class="fleet-brand laundry-brand">
                <span class="fleet-brand-text">{{ $companyName }}</span>
            </div>
            <div class="sellix-user-panel">
                <div class="sellix-user-avatar" aria-hidden="true"><i class="fa fa-user"></i></div>
                <div class="sellix-user-name">{{ $customer->name }}</div>
            </div>
            <ul class="fleet-menu portal-menu">
                <li class="fleet-menu-heading">My laundry</li>
                <li class="active"><button type="button" data-go="home"><i class="fa fa-home"></i><span class="menu-label">Home</span></button></li>
                <li><button type="button" data-go="book"><i class="fa fa-calendar"></i><span class="menu-label">Book</span></button></li>
                <li><button type="button" data-go="orders"><i class="fa fa-list"></i><span class="menu-label">Orders</span></button></li>
                <li><button type="button" data-go="account"><i class="fa fa-user"></i><span class="menu-label">Account</span></button></li>
                <li>
                    <form method="post" action="{{ $portal['logout'] ?? route('portal.logout') }}">
                        @csrf
                        <button type="submit"><i class="fa fa-sign-out"></i><span class="menu-label">Sign out</span></button>
                    </form>
                </li>
            </ul>
        </aside>
        <div class="fleet-main" id="fleet-main">
            <header class="fleet-topbar">
                <div class="fleet-topbar-left">
                    <button type="button" class="fleet-icon-btn" id="fleet-sidebar-toggle" aria-label="Toggle menu"><i class="fa fa-bars"></i></button>
                    <strong>Customer portal</strong>
                </div>
                <div class="fleet-topbar-right">
                    <span>{{ $customer->name }}</span>
                </div>
            </header>
            <main class="fleet-content">
    <div class="pt-app">
        @if(session('error'))
            <div class="pt-error">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="pt-ok">{{ session('success') }}</div>
        @endif

        <section class="pt-screen" data-screen="home">
            <div class="pt-head">
                <div>
                    <p class="pt-hello">Hello</p>
                    <h1 class="pt-name">{{ $first }}</h1>
                </div>
                <button type="button" class="pt-bell" data-go="orders" aria-label="Notifications">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5"/><path d="M9 17a3 3 0 0 0 6 0"/></svg>
                    @if($unread > 0)<span class="pt-badge">{{ $unread }}</span>@endif
                </button>
            </div>
            <div class="pt-search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3-3"/></svg>
                <input id="pt-find" type="search" placeholder="Search laundry service...">
            </div>
            <div class="pt-hero">
                <h2>What Service Do You Need Today?</h2>
                <button type="button" data-go="book">Book Now</button>
            </div>
            <div class="pt-grid" id="pt-tiles">
                @foreach($tiles as $label)
                    <button type="button" class="pt-tile" data-name="{{ strtolower($label) }}" data-go="book" data-label="{{ $label }}">
                        <span class="pt-ico">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M6 7l1 13h10l1-13M9 7V5a3 3 0 0 1 6 0v2"/></svg>
                        </span>
                        <strong>{{ $label }}</strong>
                    </button>
                @endforeach
            </div>
            @if($pickups->isNotEmpty())
                <div class="pt-card" style="margin-top:16px;">
                    <h3>Upcoming collection</h3>
                    @foreach($pickups->take(2) as $pickup)
                        @php $bill = $pickup->sale; @endphp
                        <p class="pt-item"><b>{{ $pickup->service_name ?: 'Laundry' }}</b> · {{ $pickup->kindLabel() }} · {{ optional($pickup->pickup_date)->format('d M Y') }}</p>
                        @if($bill)
                            <p class="pt-meta">Amount to pay {{ $money }} {{ number_format($bill->remainingBalance(), 2) }} · {{ $bill->paymentStatusLabel() }}</p>
                        @else
                            <p class="pt-meta">Not billed yet</p>
                        @endif
                        <p class="pt-meta">{{ $pickup->statusLabel() }}@if($pickup->address) · {{ $pickup->address }}@endif</p>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="pt-screen" data-screen="orders" hidden>
            <h1 class="pt-name">My laundry</h1>
            @forelse($notices as $notice)
                <div class="pt-note"><strong>{{ $notice->title }}</strong>{{ $notice->body }}</div>
            @empty
            @endforelse
            @forelse($orders as $order)
                @php
                    $steps = \App\Http\Controllers\CustomerPortalController::steps();
                    $current = \App\Http\Controllers\CustomerPortalController::currentStep($order->laundry_status);
                    $passed = true;
                @endphp
                <article class="pt-card">
                    <h3>{{ $order->number }}</h3>
                    <p class="pt-status">{{ \App\Http\Controllers\CustomerPortalController::statusText($order->laundry_status) }}</p>
                    <div class="pt-pay">
                        <div>
                            <span>Amount to pay</span>
                            <strong>{{ $money }} {{ number_format($order->remainingBalance(), 2) }}</strong>
                        </div>
                        <b class="pt-bill {{ $order->payment_status }}">{{ $order->paymentStatusLabel() }}</b>
                    </div>
                    <p class="pt-meta">Total {{ $money }} {{ number_format((float) $order->total, 2) }} · Paid {{ $money }} {{ number_format((float) $order->paid_amount, 2) }}</p>
                    <div class="pt-steps">
                        @foreach($steps as $key => $label)
                            @php
                                $class = $key === $current ? 'now' : ($passed ? 'done' : '');
                                if ($key === $current) $passed = false;
                            @endphp
                            <div class="pt-step {{ $class }}"><i></i>{{ $label }}</div>
                        @endforeach
                    </div>
                    <p class="pt-meta">{{ optional($order->sale_date)->format('d M Y') }}</p>
                    @foreach($order->items as $item)
                        <p class="pt-item">{{ $item->name }}@if(method_exists($item, 'measureLabel')) · {{ $item->measureLabel() }}@endif</p>
                    @endforeach
                </article>
            @empty
                <div class="pt-card"><p class="pt-meta">No laundry orders yet. Book a collection from Home.</p></div>
            @endforelse
            <button type="button" class="pt-install" id="pt-alerts">Notify me when laundry is ready</button>
        </section>

        <section class="pt-screen" data-screen="book" hidden>
            <h1 class="pt-name">Book a service</h1>
            <p class="pt-meta">Tell us what you need and pin where we should collect or deliver.</p>
            <form method="post" action="{{ $portal['book'] ?? route('portal.book') }}" class="pt-card" id="pt-book">
                @csrf
                <label>Service</label>
                <div class="pt-choice pt-services">
                    @foreach($tiles as $label)
                        <label>
                            <input type="radio" name="service_name" value="{{ $label }}" {{ old('service_name', $tiles[0]) === $label ? 'checked' : '' }} required>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="pt-choice" style="margin-top:12px;">
                    <label><input type="radio" name="kind" value="pickup" checked><span>Collection</span></label>
                    <label><input type="radio" name="kind" value="delivery"><span>Delivery</span></label>
                </div>
                <label for="pt-date">Date</label>
                <input id="pt-date" type="date" name="pickup_date" min="{{ now()->toDateString() }}" value="{{ old('pickup_date', now()->toDateString()) }}" required>
                <label for="pt-address">Address</label>
                <input id="pt-address" name="address" value="{{ old('address', $customer->address) }}" placeholder="Estate, road, house" required>
                <label>Pin the location</label>
                <div id="pt-map"></div>
                <button type="button" class="pt-loc" id="pt-locate">Use my location</button>
                <input type="hidden" name="latitude" id="pt-lat" value="{{ old('latitude') }}" required>
                <input type="hidden" name="longitude" id="pt-lng" value="{{ old('longitude') }}" required>
                <label for="pt-notes">Note</label>
                <textarea id="pt-notes" name="notes" placeholder="Gate, bag colour, or when you are home">{{ old('notes') }}</textarea>
                @if($errors->any())
                    <div class="pt-error">{{ $errors->first() }}</div>
                @endif
                <button class="pt-go" type="submit">Request collection</button>
            </form>
        </section>

        <section class="pt-screen" data-screen="account" hidden>
            <h1 class="pt-name">{{ $customer->name }}</h1>
            <p class="pt-meta">{{ $customer->mobile ?: $customer->phone }}</p>
            <button type="button" class="pt-install" data-pwa-install hidden>Install App</button>
            <p class="pt-meta">Install App keeps this on your phone. On iPhone use Share, then Add to Home Screen.</p>
            <form method="post" action="{{ $portal['logout'] ?? route('portal.logout') }}">
                @csrf
                <button type="submit" class="pt-out">Sign out</button>
            </form>
        </section>
    </div>
            </main>
        </div>
    </div>
    <nav class="pt-nav">
        <button type="button" class="on" data-go="home">Home</button>
        <button type="button" data-go="orders">Orders</button>
        <button type="button" data-go="book">Book</button>
        <button type="button" data-go="account">Account</button>
    </nav>
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    (function () {
        var map, marker;
        function show(name) {
            document.querySelectorAll('.pt-screen').forEach(function (screen) {
                screen.hidden = screen.getAttribute('data-screen') !== name;
            });
            document.querySelectorAll('.pt-nav button').forEach(function (button) {
                button.classList.toggle('on', button.getAttribute('data-go') === name);
            });
            document.querySelectorAll('.portal-menu li').forEach(function (item) {
                var button = item.querySelector('[data-go]');
                item.classList.toggle('active', !!(button && button.getAttribute('data-go') === name));
            });
            if (name === 'book') setTimeout(initMap, 40);
        }
        function pin(lat, lng) {
            document.getElementById('pt-lat').value = lat.toFixed(6);
            document.getElementById('pt-lng').value = lng.toFixed(6);
            if (!map) return;
            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function (event) {
                    var point = event.target.getLatLng();
                    pin(point.lat, point.lng);
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
            map.setView([lat, lng], 16);
        }
        function initMap() {
            if (map || typeof L === 'undefined') return;
            var lat = parseFloat(document.getElementById('pt-lat').value) || -1.286389;
            var lng = parseFloat(document.getElementById('pt-lng').value) || 36.817223;
            map = L.map('pt-map').setView([lat, lng], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
            map.on('click', function (event) { pin(event.latlng.lat, event.latlng.lng); });
            if (document.getElementById('pt-lat').value) pin(lat, lng);
            setTimeout(function () { map.invalidateSize(); }, 80);
        }
        document.querySelectorAll('[data-go]').forEach(function (button) {
            button.addEventListener('click', function () {
                var label = button.getAttribute('data-label');
                if (label) {
                    document.querySelectorAll('input[name="service_name"]').forEach(function (input) {
                        input.checked = input.value === label;
                    });
                }
                show(button.getAttribute('data-go'));
            });
        });
        var find = document.getElementById('pt-find');
        if (find) {
            find.addEventListener('input', function () {
                var query = find.value.toLowerCase();
                document.querySelectorAll('.pt-tile').forEach(function (tile) {
                    tile.hidden = query !== '' && tile.getAttribute('data-name').indexOf(query) === -1;
                });
            });
        }
        var locate = document.getElementById('pt-locate');
        if (locate) {
            locate.addEventListener('click', function () {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition(function (position) {
                    pin(position.coords.latitude, position.coords.longitude);
                });
            });
        }
        var alerts = document.getElementById('pt-alerts');
        var alertUrl = @json($portal['alerts'] ?? route('portal.alerts'));
        function poll() {
            if (!window.Notification || Notification.permission !== 'granted') return;
            fetch(alertUrl, { headers: { 'Accept': 'application/json' } })
                .then(function (response) { return response.ok ? response.json() : { alerts: [] }; })
                .then(function (data) {
                    (data.alerts || []).forEach(function (alert) {
                        try { new Notification(alert.title, { body: alert.body }); } catch (e) {}
                    });
                }).catch(function () {});
        }
        if (alerts) {
            alerts.addEventListener('click', function () {
                if (window.Notification) Notification.requestPermission().then(poll);
            });
            if (window.Notification && Notification.permission === 'granted') setInterval(poll, 20000);
        }
        if (@json($errors->any())) show('book');
    })();
    </script>
@endif
@endsection
