@push('styles')
<style>
    .mega-menu-auto {
        display: flex;
        flex-wrap: wrap;
        gap: 40px;
        width: 100%;
        padding: 30px 40px;
        max-height: 70vh;
        overflow-y: auto;
    }

    .mega-menu-auto > .col {
        flex: 0 0 auto;
        width: auto;
        white-space: normal;
    }

    .mega-menu-auto .mega-menu-title {
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .02em;
        margin-bottom: 12px;
        position: relative;
        padding-bottom: 8px;
    }

    .mega-menu-auto .mega-menu-title::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        width: 28px;
        height: 2px;
        background: var(--bs-primary, #2fb35b);
    }

    .mega-menu-auto ul.mb-n2 {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .mega-menu-auto ul.mb-n2 li {
        margin-bottom: 10px;
    }

    .mega-menu-auto ul.mb-n2 li a {
        color: #333;
        font-size: 14px;
        transition: color .15s ease;
        white-space: normal;
    }

    .mega-menu-auto ul.mb-n2 li a:hover {
        color: var(--bs-primary, #2fb35b);
    }
</style>



@endpush


{{--
    Full-screen site preloader.

    Include it as the FIRST thing inside <body> in storefront/layouts/app.blade.php:

        @include('storefront.partials.preloader')

    It covers the page until everything has loaded, then fades out and removes
    itself. Three things make sure it can never trap a visitor behind it:
      1. the script hides it on "load" (after a short minimum, so it never just flashes);
      2. the script hides it after 6s no matter what (a slow image shouldn't hold the page);
      3. a pure-CSS fallback hides it after 6.5s even if the script never runs at all.
--}}
@php
    $preloaderSettings = \App\Models\Setting::current();

    $preloaderLogo = ! empty($preloaderSettings?->logo)
        ? \Illuminate\Support\Facades\Storage::url($preloaderSettings->logo)
        : asset('storefront/assets/images/logo/logo.png');

    $preloaderName = $preloaderSettings?->site_name ?: config('app.name', 'Restaurant');
@endphp
@php
    $preloaderName = $preloaderName ?? 'Stackhouse';
    $preloaderLogo = $preloaderLogo ?? null;
@endphp

<style>
    #site-preloader {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        opacity: 1;
        visibility: visible;
        transition: opacity .5s ease, visibility .5s ease;
        /* CSS-only failsafe: hides the overlay even if the script below never runs. */
        animation: sp-failsafe .01s linear 6.5s forwards;
    }

    #site-preloader.is-hidden {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }

    @keyframes sp-failsafe {
        to { opacity: 0; visibility: hidden; pointer-events: none; }
    }

    #site-preloader .sp-inner {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 16px;
        padding: 24px;
        text-align: center;
    }

    #site-preloader .sp-logo {
        display: block;
        max-width: 190px;
        max-height: 72px;
        width: auto;
        height: auto;
        animation: sp-pulse 2.4s ease-in-out infinite;
    }

    #site-preloader .sp-grill { position: relative; width: min(240px, 80vw); }
    #site-preloader .sp-grill svg { display: block; width: 100%; height: auto; overflow: visible; }

    /* Flames flicker, each on its own rhythm */
    #site-preloader .sp-f { transform-box: fill-box; transform-origin: 50% 100%; }
    #site-preloader .sp-f1 { animation: sp-flicker 1.1s ease-in-out infinite; }
    #site-preloader .sp-f2 { animation: sp-flicker .8s ease-in-out infinite reverse; }
    #site-preloader .sp-f3 { animation: sp-flicker .6s ease-in-out infinite; }
    @keyframes sp-flicker {
        0%, 100% { transform: scale(1, 1) rotate(0deg); }
        25%      { transform: scale(.94, 1.12) rotate(-3deg); }
        50%      { transform: scale(1.05, .9) rotate(2deg); }
        75%      { transform: scale(.97, 1.07) rotate(-1deg); }
    }

    /* Steak sizzles gently on the grill */
    #site-preloader .sp-steak { animation: sp-sizzle 1.6s ease-in-out infinite; }
    @keyframes sp-sizzle { 50% { transform: translateY(-4px); } }

    #site-preloader .sp-ember {
        position: absolute;
        bottom: 45%;
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background: #ff8a1f;
        opacity: 0;
        animation: sp-ember 1.8s ease-out infinite;
    }
    #site-preloader .sp-e1 { left: 22%; }
    #site-preloader .sp-e2 { left: 45%; animation-delay: .6s; background: #ffb703; }
    #site-preloader .sp-e3 { left: 72%; animation-delay: 1.1s; }
    #site-preloader .sp-e4 { left: 58%; animation-delay: 1.4s; background: #D12026; }
    @keyframes sp-ember {
        0%   { transform: translateY(0) scale(1); opacity: 0; }
        15%  { opacity: .9; }
        100% { transform: translateY(-100px) scale(.2); opacity: 0; }
    }

    #site-preloader .sp-caption {
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: #6b7280;
    }

    #site-preloader .sp-bar {
        width: 150px;
        height: 3px;
        border-radius: 3px;
        background: #f3e3e3;
        overflow: hidden;
    }

    #site-preloader .sp-bar span {
        display: block;
        width: 40%;
        height: 100%;
        border-radius: 3px;
        background: linear-gradient(90deg, #D12026, #ff8a1f);
        animation: sp-slide 1.2s ease-in-out infinite;
    }

    @keyframes sp-slide {
        0%   { transform: translateX(-100%); }
        100% { transform: translateX(260%); }
    }

    @keyframes sp-pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50%      { opacity: .82; transform: scale(.97); }
    }

    /* Respect "reduce motion": keep the picture, drop the movement.
       (Selector targets descendants only, so the CSS failsafe on the
       overlay itself keeps working.) */
    @media (prefers-reduced-motion: reduce) {
        #site-preloader .sp-inner * { animation: none !important; }
        #site-preloader .sp-bar span { width: 100%; }
        #site-preloader .sp-ember { display: none; }
    }
</style>

<div id="site-preloader" role="status" aria-live="polite" aria-label="Loading {{ $preloaderName }}">
    <div class="sp-inner">
<!-- 
        @if ($preloaderLogo)
            <img class="sp-logo" src="{{ $preloaderLogo }}" alt="{{ $preloaderName }}" onerror="this.style.display='none'">
        @endif -->

        <div class="sp-grill" aria-hidden="true">
            <span class="sp-ember sp-e1"></span>
            <span class="sp-ember sp-e2"></span>
            <span class="sp-ember sp-e3"></span>
            <span class="sp-ember sp-e4"></span>

            <svg viewBox="0 0 200 170" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="sp-g1" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#ff7a1f"/><stop offset="1" stop-color="#D12026"/>
                    </linearGradient>
                    <linearGradient id="sp-g2" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#ffe066"/><stop offset="1" stop-color="#ff7a18"/>
                    </linearGradient>
                </defs>

                <g transform="translate(45 112) scale(1.05)"><path class="sp-f sp-f1" fill="url(#sp-g1)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(82 108) scale(1.45)"><path class="sp-f sp-f2" fill="url(#sp-g1)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(122 108) scale(1.3)"><path class="sp-f sp-f3" fill="url(#sp-g1)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(160 112) scale(1.0)"><path class="sp-f sp-f1" fill="url(#sp-g1)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(64 112) scale(0.8)"><path class="sp-f sp-f3" fill="url(#sp-g2)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(103 108) scale(1.05)"><path class="sp-f sp-f1" fill="url(#sp-g2)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(142 112) scale(0.82)"><path class="sp-f sp-f2" fill="url(#sp-g2)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>

                <g class="sp-steak">
                    <path fill="#5a2414" d="M30 108 C28 82 58 70 88 76 C112 80 132 66 156 76 C180 86 182 112 164 126 C146 142 118 128 92 136 C62 146 32 134 30 108 Z"/>
                    <path fill="#8e3b20" d="M30 100 C28 74 58 62 88 68 C112 72 132 58 156 68 C180 78 182 104 164 118 C146 134 118 120 92 128 C62 138 32 126 30 100 Z"/>
                    <path fill="none" stroke="#f3d9b8" stroke-width="5" stroke-linecap="round" d="M40 88 C48 72 68 71 86 75 C110 80 132 66 153 74"/>
                    <g stroke="#3d170c" stroke-width="6" stroke-linecap="round">
                        <path d="M56 112 L82 84"/>
                        <path d="M82 114 L112 83"/>
                        <path d="M112 109 L140 80"/>
                        <path d="M141 109 L160 90"/>
                    </g>
                </g>

                <g stroke="#2f2f33" stroke-width="5" stroke-linecap="round">
                    <path d="M18 142 H182"/>
                    <path d="M40 142 V158 M70 142 V158 M100 142 V158 M130 142 V158 M160 142 V158"/>
                </g>

                <g transform="translate(48 158) scale(0.35)"><path class="sp-f sp-f2" fill="url(#sp-g2)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(78 160) scale(0.45)"><path class="sp-f sp-f3" fill="url(#sp-g1)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(112 160) scale(0.38)"><path class="sp-f sp-f1" fill="url(#sp-g2)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
                <g transform="translate(146 159) scale(0.46)"><path class="sp-f sp-f2" fill="url(#sp-g1)" d="M0 0 C-22 0 -28 -22 -16 -40 C-14 -28 -8 -26 -7 -30 C-12 -50 0 -62 4 -76 C6 -54 28 -44 26 -22 C25 -8 14 0 0 0 Z"/></g>
            </svg>
        </div>

        <p class="sp-caption">{{ $preloaderName }}</p>
        <div class="sp-bar" aria-hidden="true"><span></span></div>

    </div>
</div>

{{-- Without JavaScript the script below can't run, so don't show it at all. --}}
<noscript><style>#site-preloader { display: none !important; }</style></noscript>

<script>
(function () {
    var overlay = document.getElementById('site-preloader');
    if (! overlay) return;

    var MIN_MS = 700;    // stay up at least this long, so a fast load doesn't just flash
    var MAX_MS = 6000;   // never keep the visitor waiting longer than this

    var shownAt = Date.now();
    var hidden  = false;

    function hide() {
        if (hidden) return;
        hidden = true;

        overlay.classList.add('is-hidden');

        // Remove it once the fade has finished, so it can't catch clicks or linger in the DOM.
        setTimeout(function () {
            if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
        }, 700);
    }

    function pageLoaded() {
        var remaining = Math.max(0, MIN_MS - (Date.now() - shownAt));
        setTimeout(hide, remaining);
    }

    if (document.readyState === 'complete') {
        pageLoaded();
    } else {
        window.addEventListener('load', pageLoaded);
    }

    // Failsafe: a slow image or a stalled request must not hold the page hostage.
    setTimeout(hide, MAX_MS);

    // Back/forward button: the browser may restore the page from its cache in
    // whatever state it was left, so make sure the overlay isn't showing.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) hide();
    });
})();
</script>


<div class="header section">

    <!-- Header Top -->
    <!-- <div class="header-top bg-light">
        <div class="container">
            <div class="row row-cols-xl-2 align-items-center">
                <div class="col d-none d-lg-block">
                    <div class="header-top-lan-curr-link">
                        <div class="header-top-links">
                            <span>Call Us</span><a href="tel:+10123456789"> +1 (012) 345-6789</a>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <p class="header-top-message">
                        Order online for pickup or delivery.
                        @if (isset($topFlashDeal))
                            <a href="{{ route('storefront.home') }}#deals">See today's deal</a>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div> -->
@php   $settings = \App\Models\Setting::first(); @endphp
    <!-- Header Bottom -->
    <div class="header-bottom">
        <div class="header-sticky">
            <div class="container">
                <div class="row align-items-center">

                    <div class="col-xl-2 col-6">
                        <div class="header-logo">
                            <a href="{{ route('storefront.home') }}">
                                <img src="{{ Storage::url($settings->logo) ?? asset('storefront/assets/images/logo/logo.png') }}" alt="{{ config('app.name') }}" />
                            </a>
                        </div>
                    </div>

                    <div class="col-xl-8 d-none d-xl-block">
                        <div class="main-menu position-relative">
                            <ul>
                                <li><a href="{{ route('storefront.home') }}"><span>Home</span></a></li>

                                <li class="has-children position-static">
                                    <a href="{{ route('storefront.menu.index') }}"><span>Menu</span> <i class="fa fa-angle-down"></i></a>
                                    <ul class="mega-menu mega-menu-auto">
                                        @forelse ($categories ?? [] as $main)
                                            <li class="col">
                                                <h4 class="mega-menu-title">{{ $main->name }}</h4>
                                                <ul class="mb-n2">
                                                    @forelse ($main->children as $child)
                                                        <li><a href="{{ route('storefront.category', $child->slug) }}">{{ $child->name }}</a></li>
                                                    @empty
                                                        <li><a href="{{ route('storefront.category', $main->slug) }}">{{ $main->name }}</a></li>
                                                    @endforelse
                                                </ul>
                                            </li>
                                        @empty
                                            <li class="col">
                                                <h4 class="mega-menu-title">Full Menu</h4>
                                                <ul class="mb-n2">
                                                    <li><a href="{{ route('storefront.home') }}#menu">Browse Dishes</a></li>
                                                </ul>
                                            </li>
                                        @endforelse
                                    </ul>
                                </li>

                                 <li><a href="{{ route('storefront.deals.index') }}"><span>Deals</span></a></li>
                                <li><a href="{{ route('storefront.track-order') }}"><span>Track Order</span></a></li>
                                <li><a href="{{route('storefront.contact')}}"><span>Contact</span></a></li>
                                <li><a href="{{route('storefront.booking')}}"><span>Reservation</span></a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-xl-2 col-6">
                        <div class="header-actions">
                            <a href="javascript:void(0)" class="header-action-btn header-action-btn-search"><i class="pe-7s-search"></i></a>

                            @auth('customer')
                                <a href="{{ route('storefront.account') }}" class="header-action-btn d-none d-md-block">
                                    <i class="pe-7s-user"></i>
                                </a>
                            @else
                                <a href="{{ route('storefront.login') }}" class="header-action-btn d-none d-md-block">
                                    <i class="pe-7s-user"></i>
                                </a>
                            @endauth

                            <a href="javascript:void(0)" class="header-action-btn header-action-btn-cart">
                                <i class="pe-7s-shopbag"></i>
<span class="header-action-num" style="background-color: #D22027 !important; color: #FFFFFF !important;">{{ $cartCount ?? 0 }}</span>                           </a>
                            <a href="javascript:void(0)" class="header-action-btn header-action-btn-menu d-xl-none d-lg-block">
                                <i class="fa fa-bars"></i>
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div class="mobile-menu-wrapper">
        <div class="offcanvas-overlay"></div>
        <div class="mobile-menu-inner">
            <div class="offcanvas-btn-close"><i class="pe-7s-close"></i></div>

           <div class="mobile-navigation">
    <nav>
        <ul class="mobile-menu">
            <li><a href="{{ route('storefront.home') }}">Home</a></li>

            @forelse ($categories ?? [] as $main)
                @if ($main->children->isNotEmpty())
                    <li class="has-children">
                        <a href="#">{{ $main->name }} <i class="fa fa-angle-down"></i></a>
                        <ul class="dropdown">
                            @foreach ($main->children as $child)
                                <li><a href="{{ route('storefront.category', $child->slug) }}">{{ $child->name }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li><a href="{{ route('storefront.category', $main->slug) }}">{{ $main->name }}</a></li>
                @endif
            @empty
                <li><a href="{{ route('storefront.home') }}#menu">Full Menu</a></li>
            @endforelse

            <li><a href="{{ route('storefront.deals.index') }}"><span>Deals</span></a></li>
            <li><a href="{{ route('storefront.track-order') }}"><span>Track Order</span></a></li>
            <li><a href="{{ route('storefront.booking') }}"><span>Reservation</span></a></li>
            <li><a href="{{ route('storefront.contact') }}"><span>Contact</span></a></li>

            @auth('customer')
                <li><a href="{{ route('storefront.account') }}">My Account</a></li>
            @else
                <li><a href="{{ route('storefront.login') }}">Login | Register</a></li>
            @endauth
        </ul>
    </nav>
</div>
            <!-- <div class="offcanvas-lag-curr mb-6">
                <h2 class="title">Languages</h2>
                <div class="header-top-lan-curr-link">
                    <div class="header-top-lan dropdown">
                        <button class="dropdown-toggle" data-bs-toggle="dropdown">English <i class="fa fa-angle-down"></i></button>
                        <ul class="dropdown-menu dropdown-menu-right animate slideIndropdown">
                            <li><a class="dropdown-item" href="#">English</a></li>
                            <li><a class="dropdown-item" href="#">Spanish</a></li>
                        </ul>
                    </div>
                    <div class="header-top-curr dropdown">
                        <button class="dropdown-toggle" data-bs-toggle="dropdown">USD <i class="fa fa-angle-down"></i></button>
                        <ul class="dropdown-menu dropdown-menu-right animate slideIndropdown">
                            <li><a class="dropdown-item" href="#">USD</a></li>
                        </ul>
                    </div>
                </div>
            </div> -->

            @php
    $mobileMenuSettings = \App\Models\Setting::current();
@endphp

<div class="mt-auto">
    <ul class="contact-links">
        @if ($mobileMenuSettings->phone)
            <li><i class="fa fa-phone"></i><a href="tel:{{ $mobileMenuSettings->phone }}"> {{ $mobileMenuSettings->phone }}</a></li>
        @endif
        @if ($mobileMenuSettings->email)
            <li><i class="fa fa-envelope-o"></i><a href="mailto:{{ $mobileMenuSettings->email }}"> {{ $mobileMenuSettings->email }}</a></li>
        @endif
        @forelse ($mobileMenuSettings->groupedOpeningHours() as $group)
            <li><i class="fa fa-clock-o"></i> <span>{{ $group['label'] }}, {{ $group['hours'] }}</span></li>
        @empty
            <li><i class="fa fa-clock-o"></i> <span>Hours not set yet.</span></li>
        @endforelse
    </ul>

    @if ($mobileMenuSettings->facebook || $mobileMenuSettings->instagram)
        <div class="widget-social">
            @if ($mobileMenuSettings->facebook)
                <a title="Facebook" href="{{ $mobileMenuSettings->facebook }}" target="_blank" rel="noopener"><i class="fa fa-facebook-f"></i></a>
            @endif
            @if ($mobileMenuSettings->instagram)
                <a title="Instagram" href="{{ $mobileMenuSettings->instagram }}" target="_blank" rel="noopener"><i class="fa fa-instagram"></i></a>
            @endif
        </div>
    @endif
</div>
        </div>
    </div>

    <!-- Search Offcanvas -->
    <div class="offcanvas-search">
        <div class="offcanvas-search-inner">
            <div class="offcanvas-btn-close"><i class="pe-7s-close"></i></div>
            <form class="offcanvas-search-form" action="{{ route('storefront.search') }}" method="GET">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search the menu..." class="offcanvas-search-input">
            </form>
        </div>
    </div>

    <!-- Cart Offcanvas -->
    <div class="cart-offcanvas-wrapper">
        <div class="offcanvas-overlay"></div>
        <div class="cart-offcanvas-inner">
            <div class="offcanvas-btn-close"><i class="pe-7s-close"></i></div>
<div class="offcanvas-cart-content" id="cart-offcanvas-content">
    @include('storefront.partials.cart-offcanvas-content')
</div>
        </div>
    </div>

</div>