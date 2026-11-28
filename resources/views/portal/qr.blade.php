@extends('layouts.fleet')

@section('title', 'Customer App')

@section('content')
@include('layouts.partials.page-header', [
    'title' => 'Customer App',
    'subtitle' => 'Scan to install ' . $companyName,
    'backUrl' => route('customers.index'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Customer App'],
    ],
])

<div class="sx-box" style="background:#fff;border:1px solid #eceff3;border-radius:8px;padding:24px;text-align:center;max-width:520px;">
    <p style="margin-top:0;">Customers of <strong>{{ $companyName }}</strong> scan this code, sign in with their mobile number and PIN, then install the app. Each laundry has its own code.</p>
    <div style="display:inline-block;background:#fff;padding:12px;">{!! $qr !!}</div>
    <p style="word-break:break-all;"><a href="{{ $url }}">{{ $url }}</a></p>
    <button type="button" class="btn btn-primary" onclick="window.print()">Print QR</button>
</div>
@endsection
