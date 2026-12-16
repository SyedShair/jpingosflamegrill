@php
    $footerSettings = \App\Models\Setting::current();
@endphp

{{-- Floating WhatsApp / Instagram / TikTok icons on the right edge of the screen --}}
@include('storefront.partials.social-float', ['settings' => $footerSettings])

<footer class="section footer-section">
    <div class="footer-top section-padding">
        <div class="container">
            <div class="row mb-n10">
                <div class="col-12 col-sm-6 col-lg-4 col-xl-4 mb-10">
                    <div class="single-footer-widget">
                        @if ($footerSettings->logo)
                            <a href="{{ url('/') }}" class="footer-logo d-inline-block mb-4">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($footerSettings->logo) }}"
                                     alt="{{ $footerSettings->site_name ?: config('app.name', 'Restaurant') }}"
                                     style="max-height: 90px; max-width: 220px; width: auto; height: auto;">
                            </a>
                        @endif
                        <h2 class="widget-title">Contact Us</h2>
                        <p class="desc-content">Come in, call ahead, or order online for pickup and delivery.</p>
                        <ul class="widget-address">
                            @if ($footerSettings->phone)
                                <li><span>Call to: </span> <a href="tel:{{ $footerSettings->phone }}">{{ $footerSettings->phone }}</a></li>
                            @endif
                            @if ($footerSettings->whatsapp)
                                <li><span>WhatsApp: </span> <a href="https://wa.me/{{ preg_replace('/\D/', '', $footerSettings->whatsapp) }}" target="_blank" rel="noopener">{{ $footerSettings->whatsapp }}</a></li>
                            @endif
                            @if ($footerSettings->email)
                                <li><span>Mail to: </span> <a href="mailto:{{ $footerSettings->email }}">{{ $footerSettings->email }}</a></li>
                            @endif
                        </ul>

                        @if ($footerSettings->facebook || $footerSettings->instagram)
                            <div class="widget-social justify-content-start mt-4">
                                @if ($footerSettings->facebook)
                                    <a title="Facebook" href="{{ $footerSettings->facebook }}" target="_blank" rel="noopener"><i class="fa fa-facebook-f"></i></a>
                                @endif
                                @if ($footerSettings->instagram)
                                    <a title="Instagram" href="{{ $footerSettings->instagram }}" target="_blank" rel="noopener"><i class="fa fa-instagram"></i></a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-2 col-xl-2 mb-10">
                    <div class="single-footer-widget">
                        <h2 class="widget-title">Menu</h2>
                        <ul class="widget-list">
                            @foreach ($categories ?? [] as $main)
                                <li><a href="{{ route('storefront.category', $main->slug) }}">{{ $main->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-2 col-xl-2 mb-10">
                    <div class="single-footer-widget">
                        <h2 class="widget-title">Hours</h2>
                        <ul class="widget-list">
                            @forelse ($footerSettings->groupedOpeningHours() as $group)
                                <li>{{ $group['label'] }}: {{ $group['hours'] }}</li>
                            @empty
                                <li>Hours not set yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                @include('storefront.partials.newsletter-widget')
            </div>
        </div>
    </div>

    {{-- Card scheme logos (required by the card payment provider).
         Put the official files you download from Visa, Mastercard and Amex in public/images/cards/
         named visa.svg (or .png), mastercard.svg and amex.svg. Only logos that exist are shown. --}}
    @php
        $cardLogos = [];
        foreach (['visa' => 'Visa', 'mastercard' => 'Mastercard', 'amex' => 'American Express'] as $file => $label) {
            foreach (['svg', 'png'] as $ext) {
                if (file_exists(public_path("images/cards/{$file}.{$ext}"))) {
                    $cardLogos[] = ['src' => asset("images/cards/{$file}.{$ext}"), 'label' => $label];
                    break;
                }
            }
        }
    @endphp
    @if (count($cardLogos))
        <style>
            .footer-payments {
                border-top: 1px solid rgba(255, 255, 255, .1);
            }
            .footer-payments .payments-label {
                font-size: 14px;
                letter-spacing: .02em;
                opacity: .75;
            }
            .footer-payments .payments-list {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                align-items: center;
                gap: 12px;
                margin: 0;
                padding: 0;
                list-style: none;
            }
            /* Every logo sits in an identical tile, so all three look the same size */
            .footer-payments .payment-logo {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 64px;
                height: 40px;
                padding: 6px 8px;
                background: #fff;
                border-radius: 6px;
                box-shadow: 0 1px 3px rgba(0, 0, 0, .35);
            }
            .footer-payments .payment-logo img {
                display: block;
                max-width: 100%;
                max-height: 100%;
                width: 100%;
                height: 100%;
                object-fit: contain;
            }
            @media (max-width: 575.98px) {
                .footer-payments .payment-logo {
                    width: 56px;
                    height: 36px;
                }
            }
        </style>

        <div class="footer-payments py-3">
            <div class="container d-flex flex-wrap justify-content-center align-items-center gap-3">
                <span class="payments-label">We accept</span>
                <ul class="payments-list" aria-label="Accepted payment cards">
                    @foreach ($cardLogos as $logo)
                        <li class="payment-logo" title="{{ $logo['label'] }}">
                            <img src="{{ $logo['src'] }}" alt="{{ $logo['label'] }}" loading="lazy">
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Company details. Defaults are your Companies House record; they can be overridden
         in .env (BUSINESS_LEGAL_NAME, BUSINESS_COMPANY_NUMBER, BUSINESS_REGISTERED_IN,
         BUSINESS_REGISTERED_OFFICE) only if you add a config/business.php file. --}}
    @php
        $legalName  = config('business.legal_name', "Jpingo's Flame Grill Limited");
        $coNumber   = config('business.company_number', '13484768');
        $regIn      = config('business.registered_in', 'England and Wales');
        $regOffice  = config('business.registered_office', '18 Eton Grove, Nottingham, England, NG8 1FT');
    @endphp
    <style>
        .footer-legal { margin: 8px 0 0; font-size: 13px; line-height: 1.7; opacity: .75; }
        .footer-legal-links { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px 22px; margin: 0 0 12px; padding: 0; list-style: none; }
        .footer-legal-links a { font-size: 13.5px; font-weight: 600; opacity: .9; }
        .footer-legal-links a:hover { opacity: 1; text-decoration: underline; }
    </style>

    <div class="footer-bottom">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-12 text-center">
                    <ul class="footer-legal-links">
                        <li><a href="{{ url('/terms-and-conditions') }}">Terms and conditions</a></li>
                        <li><a href="{{ url('/privacy-policy') }}">Privacy policy</a></li>
                        <li><a href="{{ url('/refund-policy') }}">Refund policy</a></li>
                        <li><a href="{{ url('/contact') }}">Contact us</a></li>
                    </ul>
                    <div class="copyright-content">
                        <p class="mb-0">
                            Copyright &copy; {{ date('Y') }}
                            {!! htmlspecialchars($legalName, ENT_NOQUOTES, 'UTF-8') !!}. All Rights Reserved.
                        </p>
                        <p class="footer-legal mb-0">
                            @if ($regIn) Registered in {{ $regIn }}, @endif
                            company no. {{ $coNumber }}
                            &middot; Registered office: {{ $regOffice }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Guestplan booking widget -->
<script>
    (function(g,s,t,p,l,n){
        g["_gstpln"]={};
        (l=s.createElement(t)),(n=s.getElementsByTagName(t)[0]);
        l.async=1;l.src=p;n.parentNode.insertBefore(l,n);
    })(window,document,"script","https://cdn.guestplan.com/widget.js");
    _gstpln.accessKey = "393b113c696519decaa4a4f8bce5e74404e54d9a";
</script>