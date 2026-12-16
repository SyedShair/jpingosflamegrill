@extends('storefront.layouts.app')

@section('title', $pageTitle . ' | ' . $tradingName)

@section('content')
@php
    // Plain apostrophes (not &#039;) so the company name reads exactly as registered.
    $h = fn ($v) => htmlspecialchars((string) $v, ENT_NOQUOTES, 'UTF-8');
@endphp

<style>
    .jp-legal-page { --jp-red:#D22027; --jp-red-dark:#B01A20; --jp-cream:#F6EFE4; --jp-slate:#1C2224; --jp-slate-2:#283033; --jp-line:rgba(246,239,228,.12); --jp-muted:rgba(246,239,228,.72);
        background:var(--jp-slate); color:var(--jp-cream); }
    .jp-legal-page a { color:var(--jp-cream); }
    .jp-lp-hero { padding:60px 0 44px; text-align:center; border-bottom:1px solid var(--jp-line);
        background: radial-gradient(ellipse 60% 120% at 50% -20%, rgba(210,32,39,.26), rgba(210,32,39,0) 70%), var(--jp-slate); }
    .jp-lp-kicker { font-size:12px; font-weight:700; letter-spacing:.3em; text-transform:uppercase; color:var(--jp-red); }
    .jp-lp-title { margin:10px 0 0; font-size:38px; font-weight:800; line-height:1.15; text-transform:uppercase; color:var(--jp-cream); }
    .jp-lp-updated { margin:14px 0 0; font-size:14px; color:var(--jp-muted); }
    .jp-lp-body { padding:48px 0 64px; }
    .jp-lp-card { background:var(--jp-slate-2); border:1px solid var(--jp-line); border-radius:16px; padding:36px 40px; box-shadow:0 18px 40px rgba(0,0,0,.28); }
    .jp-lp-card h2 { margin:34px 0 10px; font-size:19px; font-weight:800; color:var(--jp-cream); }
    .jp-lp-card h2:first-child { margin-top:0; }
    .jp-lp-card p, .jp-lp-card li { font-size:15.5px; line-height:1.75; color:var(--jp-muted); }
    .jp-lp-card ul { padding-left:22px; margin:0 0 14px; }
    .jp-lp-card li { margin-bottom:6px; }
    .jp-lp-card strong { color:var(--jp-cream); }
    .jp-lp-card a { text-decoration:underline; text-decoration-color:rgba(210,32,39,.8); text-underline-offset:3px; }
    .jp-lp-side { position:sticky; top:20px; }
    .jp-lp-box { background:var(--jp-slate-2); border:1px solid var(--jp-line); border-left:4px solid var(--jp-red); border-radius:14px; padding:22px 24px; margin-bottom:18px; font-size:14.5px; line-height:1.65; color:var(--jp-muted); }
    .jp-lp-box h3 { margin:0 0 10px; font-size:13px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; color:var(--jp-cream); }
    .jp-lp-box strong { color:var(--jp-cream); }
    .jp-lp-links { list-style:none; margin:0; padding:0; }
    .jp-lp-links li { margin:0 0 8px; }
    .jp-lp-links a { text-decoration:none; border-bottom:1px solid rgba(246,239,228,.25); }
    .jp-lp-links a.is-current { color:var(--jp-red); border-color:var(--jp-red); font-weight:700; }
    @media (max-width: 991px) { .jp-lp-side { position:static; margin-top:24px; } .jp-lp-title { font-size:30px; } }
    @media (max-width: 575px) { .jp-lp-card { padding:26px 20px; } .jp-lp-title { font-size:25px; } .jp-lp-hero { padding:44px 0 34px; } }
</style>

<div class="jp-legal-page">

    <div class="jp-lp-hero">
        <div class="container">
            <span class="jp-lp-kicker">{!! $h($tradingName) !!}</span>
            <h1 class="jp-lp-title">{{ $pageTitle }}</h1>
            <p class="jp-lp-updated">Last updated: {{ $updated }}</p>
        </div>
    </div>

    <div class="jp-lp-body">
        <div class="container">
            <div class="row">

                <div class="col-12 col-lg-8">
                    <div class="jp-lp-card">
                        @include('storefront.legal.' . $page)
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="jp-lp-side">

                        <div class="jp-lp-box">
                            <h3>Who we are</h3>
                            <strong>{!! $h($legalName) !!}</strong><br>
                            @if (strcasecmp($tradingName, $legalName) !== 0) Trading as {!! $h($tradingName) !!}<br> @endif
                            @if ($coNumber) Registered in {{ $regIn }}, company no. {{ $coNumber }}<br> @endif
                            @if ($regOffice) Registered office: {{ $regOffice }} @endif
                        </div>

                        <div class="jp-lp-box">
                            <h3>Contact</h3>
                            @if ($email) <a href="mailto:{{ $email }}">{{ $email }}</a><br> @endif
                            @if ($phone) <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">{{ $phone }}</a><br> @endif
                            @if ($address) {{ $address }} @endif
                        </div>

                        <div class="jp-lp-box">
                            <h3>Our policies</h3>
                            <ul class="jp-lp-links">
                                <li><a href="{{ url('/terms-and-conditions') }}" @if ($page === 'terms') class="is-current" @endif>Terms and conditions</a></li>
                                <li><a href="{{ url('/privacy-policy') }}" @if ($page === 'privacy') class="is-current" @endif>Privacy policy</a></li>
                                <li><a href="{{ url('/refund-policy') }}" @if ($page === 'refund') class="is-current" @endif>Refund policy</a></li>
                            </ul>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>

</div>
@endsection
