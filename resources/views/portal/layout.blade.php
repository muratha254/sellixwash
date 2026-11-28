<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1565C0">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ fleet_system_short_name() }}">
    <title>@yield('title', 'My laundry')</title>
    <link rel="manifest" href="{{ $portal['manifest'] ?? route('pwa.portal-manifest') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('img/pwa/apple-touch-icon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('AdminLTE-2/bower_components/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fleet-theme.css') }}?v=14">
    <link rel="stylesheet" href="{{ asset('css/sellix-app.css') }}?v=73">
    <link rel="stylesheet" href="{{ asset('css/pwa.css') }}?v=3">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; }
        button, input, select, textarea { font-family: inherit; }
        .pt-app { max-width: none; padding: 18px 18px 28px; }
        .portal-menu button { display: flex; align-items: center; gap: 10px; width: 100%; padding: 11px 18px; border: 0; border-left: 3px solid transparent; background: transparent; color: #c8d0dc; text-align: left; font-size: 14px; }
        .portal-menu li.active button { background: #151c21; color: #fff; border-left-color: #1565C0; }
        .portal-menu li.active button .fa { color: #00BCD4; }
        .portal-menu button:hover { background: #243038; color: #fff; }
        .pt-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .pt-hello { margin: 0; color: #94a3b8; font-size: 14px; }
        .pt-name { margin: 2px 0 0; font-size: 26px; font-weight: 800; color: #0f172a; }
        .pt-bell { position: relative; width: 42px; height: 42px; border: 0; border-radius: 14px; background: #E0F7FA; color: #00BCD4; }
        .pt-badge { position: absolute; top: 6px; right: 6px; min-width: 16px; height: 16px; padding: 0 4px; border-radius: 99px; background: #ef4444; color: #fff; font-size: 10px; line-height: 16px; }
        .pt-search { display: flex; align-items: center; gap: 8px; height: 48px; padding: 0 14px; border-radius: 16px; background: #fff; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .pt-search input { flex: 1; height: 46px; border: 0; outline: none; font-size: 15px; background: transparent; }
        .pt-hero { margin: 16px 0; padding: 22px 18px; border-radius: 8px; background: #1565C0; color: #fff; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .pt-hero h2 { margin: 0; font-size: 26px; line-height: 1.15; max-width: 280px; }
        .pt-hero button { border: 0; height: 38px; padding: 0 16px; border-radius: 4px; background: #fff; color: #1565C0; font-weight: 800; }
        .pt-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .pt-tile { text-align: left; border: 1px solid #e5e7eb; background: #fff; border-radius: 8px; padding: 16px; }
        .pt-ico { width: 42px; height: 42px; border-radius: 8px; background: #E0F7FA; color: #00BCD4; display: flex; align-items: center; justify-content: center; margin-bottom: 14px; }
        .pt-tile strong { display: block; font-size: 15px; }
        .pt-tile span { color: #94a3b8; font-size: 12px; }
        .pt-nav { display: none; }
        .pt-nav button { flex: 1; height: 64px; border: 0; background: transparent; color: #94a3b8; font-size: 12px; font-weight: 700; }
        .pt-nav button.on { color: #1565C0; }
        .pt-screen[hidden] { display: none !important; }
        .pt-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 12px; }
        .pt-card h2, .pt-card h3 { margin: 0 0 8px; }
        label { display: block; margin: 12px 0 6px; font-size: 13px; font-weight: 700; }
        input, select, textarea { width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; font-size: 16px; background: #fff; }
        textarea { min-height: 72px; }
        .pt-go, .pt-install { width: 100%; margin-top: 12px; height: 46px; border: 0; border-radius: 4px; background: #1565C0; color: #fff; font-weight: 800; }
        .pt-choice { display: flex; flex-wrap: wrap; gap: 8px; }
        .pt-choice label { flex: 1; margin: 0; }
        .pt-services label { flex: 1 1 calc(50% - 8px); }
        .pt-choice input { display: none; }
        .pt-choice span { display: block; text-align: center; padding: 12px; border-radius: 12px; background: #f1f5f9; font-weight: 700; }
        .pt-choice input:checked + span { background: #E0F7FA; color: #1565C0; }
        #pt-map { height: 220px; border-radius: 16px; margin-top: 8px; }
        .pt-loc { margin-top: 8px; height: 40px; border: 0; border-radius: 4px; background: #E0F7FA; color: #1565C0; font-weight: 800; }
        .pt-error { background: #fee2e2; color: #991b1b; border-radius: 12px; padding: 10px 12px; margin-bottom: 12px; }
        .pt-ok { background: #dcfce7; color: #166534; border-radius: 12px; padding: 10px 12px; margin-bottom: 12px; }
        .pt-note { background: #E0F7FA; border-radius: 8px; padding: 12px; margin-bottom: 10px; }
        .pt-steps { display: flex; gap: 6px; margin: 10px 0; }
        .pt-step { flex: 1; font-size: 10px; text-align: center; color: #94a3b8; }
        .pt-step i { display: block; height: 6px; border-radius: 99px; background: #e2e8f0; margin-bottom: 4px; }
        .pt-step.done i, .pt-step.now i { background: #22c55e; }
        .pt-step.now { color: #0f172a; font-weight: 800; }
        .pt-status { color: #00BCD4; font-weight: 800; font-size: 13px; }
        .pt-pay { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 10px 0; padding: 10px 12px; background: #f8fafc; border-radius: 8px; }
        .pt-pay span { display: block; color: #64748b; font-size: 12px; font-weight: 700; }
        .pt-pay strong { display: block; margin-top: 2px; font-size: 18px; color: #243038; }
        .pt-bill { display: inline-block; padding: 4px 8px; border-radius: 999px; font-size: 12px; font-weight: 800; }
        .pt-bill.paid { background: #e8f6ee; color: #00a65a; }
        .pt-bill.partial { background: #fef4e6; color: #f39c12; }
        .pt-bill.unpaid, .pt-bill.pending { background: #fbeae7; color: #dd4b39; }
        .pt-item b { color: #243038; }
        @media (max-width: 768px) {
            .pt-app { max-width: 480px; margin: 0 auto; padding: 18px 16px 92px; }
            .pt-grid { grid-template-columns: 1fr 1fr; }
            .pt-nav { position: fixed; left: 0; right: 0; bottom: 0; display: flex; background: #fff; border-top: 1px solid #e5e7eb; z-index: 20; }
            .pt-hero { border-radius: 18px; }
            .pt-tile { border-radius: 18px; }
        }
        .pt-meta, .pt-item { margin: 4px 0; color: #64748b; font-size: 13px; }
        .pt-gate { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: #9aa0a6 url('{{ asset('img/portal-login-bg.jpg') }}?v=2') center / cover no-repeat; }
        .pt-gate::before { content: ''; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.18); }
        .pt-login { position: relative; z-index: 1; width: 100%; max-width: 420px; }
        .pt-login .pt-card { border-top: 6px solid #1565C0; }
        .pt-login .pt-name { margin: 0 0 8px; text-align: center; color: #1565C0; font-size: 28px; }
        .pt-switch { margin: 14px 0 0; text-align: center; }
        .pt-switch a { color: #1565C0; font-weight: 800; }
        .pt-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); }
        .pt-out { border: 0; background: #fee2e2; color: #b91c1c; height: 42px; border-radius: 12px; font-weight: 800; }
    </style>
</head>
<body class="fleet-app sellix-app">
    @yield('content')
    <script>
    (function () {
        var toggle = document.getElementById('fleet-sidebar-toggle');
        var sidebar = document.getElementById('fleet-sidebar');
        if (toggle && sidebar) {
            toggle.addEventListener('click', function () {
                sidebar.classList.toggle('open');
            });
        }
    })();
    </script>
    @include('layouts.partials.pwa-scripts')
</body>
</html>
