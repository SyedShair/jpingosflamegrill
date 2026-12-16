@extends('storefront.layouts.app')

@section('title', 'Contact Us | ' . config('app.name', 'Restaurant'))

@section('content')
@php
    $contactSettings = \App\Models\Setting::current();
    $legalName   = trim((string) config('business.legal_name'));
    $tradingName = trim((string) config('business.trading_name'));
    $phoneRaw    = (string) ($contactSettings->phone ?? '');
    $phoneHref   = preg_replace('/[^\d+]/', '', $phoneRaw);
    $waDigits    = preg_replace('/\D/', '', (string) ($contactSettings->whatsapp ?? ''));

    // Structured data: helps search engines and payment-provider checks find the legal entity.
    $schema = array_filter([
        '@context'  => 'https://schema.org',
        '@type'     => 'Restaurant',
        'name'      => $tradingName ?: config('app.name'),
        'legalName' => $legalName ?: null,
        'url'       => url('/'),
        'telephone' => $phoneRaw ?: null,
        'email'     => $contactSettings->email ?: null,
        'address'   => $contactSettings->address ?: null,
        'vatID'     => config('business.vat_number') ?: null,
    ]);
@endphp

<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

<style>
    .jp-contact { --jp-red:#D22027; --jp-red-dark:#B01A20; --jp-cream:#F6EFE4; --jp-slate:#1C2224; --jp-slate-2:#283033; --jp-line:rgba(246,239,228,.12); --jp-muted:rgba(246,239,228,.68);
        background:var(--jp-slate); color:var(--jp-cream); }
    .jp-contact a { color:var(--jp-cream); }

    /* ---- hero ---- */
    .jp-c-hero { padding:68px 0 54px; text-align:center; border-bottom:1px solid var(--jp-line);
        background: radial-gradient(ellipse 60% 120% at 50% -20%, rgba(210,32,39,.28), rgba(210,32,39,0) 70%), var(--jp-slate); }
    .jp-c-kicker { display:inline-block; font-size:12px; font-weight:700; letter-spacing:.3em; text-transform:uppercase; color:var(--jp-red); }
    .jp-c-title { margin:10px 0 0; font-size:44px; font-weight:800; line-height:1.1; text-transform:uppercase; letter-spacing:.02em; color:var(--jp-cream); }
    .jp-c-lead { max-width:560px; margin:16px auto 0; font-size:16px; line-height:1.65; color:var(--jp-muted); }
    .jp-c-rule { display:block; width:64px; height:4px; margin:22px auto 0; border-radius:4px; background:var(--jp-red); }

    /* ---- layout ---- */
    .jp-c-body { padding:56px 0 48px; }
    .jp-c-card { background:var(--jp-slate-2); border:1px solid var(--jp-line); border-radius:16px; padding:34px; box-shadow:0 18px 40px rgba(0,0,0,.28); }
    .jp-c-card h2 { margin:0 0 6px; font-size:24px; font-weight:800; color:var(--jp-cream); text-transform:uppercase; letter-spacing:.03em; }
    .jp-c-card .jp-c-sub { margin:0 0 26px; color:var(--jp-muted); font-size:14.5px; }

    /* ---- form ---- */
    .jp-c-field { margin-bottom:18px; }
    .jp-c-field label { display:block; margin-bottom:7px; font-size:12px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; color:var(--jp-muted); }
    .jp-contact .jp-c-input, .jp-contact .jp-c-textarea { display:block; width:100%; padding:14px 16px; border-radius:10px; border:1px solid var(--jp-line);
        background:var(--jp-slate); color:var(--jp-cream); font-size:15px; line-height:1.4; box-shadow:none; transition:border-color .2s ease, box-shadow .2s ease; }
    .jp-contact .jp-c-textarea { min-height:150px; resize:vertical; }
    .jp-contact .jp-c-input::placeholder, .jp-contact .jp-c-textarea::placeholder { color:rgba(246,239,228,.35); }
    .jp-contact .jp-c-input:focus, .jp-contact .jp-c-textarea:focus { outline:none; border-color:var(--jp-red); box-shadow:0 0 0 4px rgba(210,32,39,.2); }
    .jp-contact .is-invalid { border-color:#ff6b72; }
    .jp-contact .field-error { margin-top:6px; font-size:13px; color:#ff8b91 !important; }

    .jp-c-btn { display:inline-flex; align-items:center; justify-content:center; gap:10px; min-width:220px; padding:15px 30px; border:0; border-radius:8px;
        background:var(--jp-red); color:#fff; font-size:15px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; cursor:pointer;
        box-shadow:0 8px 20px rgba(210,32,39,.32); transition:background .2s ease, transform .15s ease, box-shadow .2s ease; }
    .jp-c-btn:hover { background:var(--jp-red-dark); transform:translateY(-2px); box-shadow:0 12px 26px rgba(210,32,39,.4); }
    .jp-c-btn:disabled { opacity:.75; cursor:wait; transform:none; }
    .jp-c-btn .jp-c-spin { display:none; width:16px; height:16px; border-radius:50%; border:2px solid rgba(255,255,255,.4); border-top-color:#fff; animation:jpCSpin .7s linear infinite; }
    .jp-c-btn.is-loading .jp-c-spin { display:inline-block; }
    @keyframes jpCSpin { to { transform:rotate(360deg); } }

    .jp-c-alert { display:none; margin-bottom:20px; padding:14px 18px; border-radius:10px; font-size:14.5px; line-height:1.5; }
    .jp-c-alert.ok  { background:rgba(46,160,90,.14); border:1px solid rgba(46,160,90,.55); color:#9be3b6; }
    .jp-c-alert.err { background:rgba(210,32,39,.14); border:1px solid rgba(210,32,39,.6); color:#ffb3b7; }

    /* ---- info cards ---- */
    .jp-c-info { display:flex; gap:16px; align-items:flex-start; padding:20px 22px; margin-bottom:16px; background:var(--jp-slate-2); border:1px solid var(--jp-line); border-radius:14px;
        transition:transform .25s ease, border-color .25s ease; }
    .jp-c-info:hover { transform:translateY(-3px); border-color:rgba(210,32,39,.6); }
    .jp-c-ico { flex:0 0 46px; height:46px; display:flex; align-items:center; justify-content:center; border-radius:50%; background:rgba(210,32,39,.16); color:var(--jp-red); font-size:21px; }
    .jp-c-info h3 { margin:0 0 4px; font-size:13px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; color:var(--jp-muted); }
    .jp-c-info p { margin:0; font-size:15.5px; line-height:1.55; color:var(--jp-cream); overflow-wrap:anywhere; }
    .jp-c-info a { text-decoration:none; border-bottom:1px solid rgba(246,239,228,.3); }
    .jp-c-info a:hover { border-color:var(--jp-red); color:#fff; }

    /* ---- legal details ---- */
    .jp-legal-card { padding:22px 24px; background:var(--jp-slate-2); border:1px solid var(--jp-line); border-left:4px solid var(--jp-red); border-radius:14px; }
    .jp-legal-title { margin:0 0 14px; font-size:13px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; color:var(--jp-muted); }
    .jp-legal-title i { color:var(--jp-red); margin-right:8px; }
    .jp-legal-list { margin:0; }
    .jp-legal-list > div { padding:9px 0; border-top:1px solid var(--jp-line); }
    .jp-legal-list > div:first-child { border-top:0; padding-top:0; }
    .jp-legal-list dt { font-size:11.5px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; color:var(--jp-muted); }
    .jp-legal-list dd { margin:3px 0 0; font-size:15.5px; font-weight:600; color:var(--jp-cream); overflow-wrap:anywhere; }
    .jp-legal-note { font-weight:400; color:var(--jp-muted); font-size:13.5px; }

    /* ---- map + legal strip ---- */
    .jp-c-map { padding:0 0 12px; }
    .jp-c-map .jp-c-mapbox { overflow:hidden; border-radius:16px; border:1px solid var(--jp-line); box-shadow:0 18px 40px rgba(0,0,0,.28); }
    .jp-c-map iframe { display:block; width:100%; height:380px; border:0; }
    .jp-legal-strip { margin:0; padding:26px 12px 34px; text-align:center; font-size:13px; line-height:1.7; color:var(--jp-muted); }
    .jp-legal-strip strong { color:var(--jp-cream); }

    @media (max-width: 991px) { .jp-c-title { font-size:34px; } .jp-c-hero { padding:52px 0 42px; } }
    @media (max-width: 575px) {
        .jp-c-title { font-size:28px; } .jp-c-card { padding:24px 20px; } .jp-c-btn { width:100%; }
        .jp-c-map iframe { height:300px; } .jp-c-lead { font-size:15px; }
    }
</style>

<div class="jp-contact">

    {{-- ================= HERO ================= --}}
    <div class="jp-c-hero">
        <div class="container">
            <span class="jp-c-kicker" data-aos="fade-up">Get In Touch</span>
            <h1 class="jp-c-title" data-aos="fade-up" data-aos-delay="100">Contact Us</h1>
            <p class="jp-c-lead" data-aos="fade-up" data-aos-delay="200">
                Questions about an order, a booking or anything else? Send us a message and we will get back to you as soon as we can.
            </p>
            <span class="jp-c-rule"></span>
        </div>
    </div>

    {{-- ================= FORM + DETAILS ================= --}}
    <div class="jp-c-body">
        <div class="container">
            <div class="row g-4">

                <div class="col-12 col-lg-7">
                    <div class="jp-c-card" data-aos="fade-up">
                        <h2>Send A Message</h2>
                        <p class="jp-c-sub">Fields marked * are required.</p>

                        @if (session('status-message'))
                            <div class="jp-c-alert ok" style="display:block;">{{ session('status-message') }}</div>
                        @endif

                        <div class="jp-c-alert ok" id="contact-success" role="status"></div>
                        <div class="jp-c-alert err" id="contact-error" role="alert"></div>

                        <form id="contact-form" novalidate>
                            <div class="row">
                                <div class="col-md-6 jp-c-field">
                                    <label for="contact-name">Your name *</label>
                                    <input class="jp-c-input" type="text" id="contact-name" autocomplete="name" placeholder="Full name">
                                    <div class="field-error" id="contact-name-error" style="display:none;"></div>
                                </div>
                                <div class="col-md-6 jp-c-field">
                                    <label for="contact-email">Email *</label>
                                    <input class="jp-c-input" type="email" id="contact-email" autocomplete="email" placeholder="you@example.com">
                                    <div class="field-error" id="contact-email-error" style="display:none;"></div>
                                </div>
                                <div class="col-12 jp-c-field">
                                    <label for="contact-subject">Subject *</label>
                                    <input class="jp-c-input" type="text" id="contact-subject" placeholder="How can we help?">
                                    <div class="field-error" id="contact-subject-error" style="display:none;"></div>
                                </div>
                                <div class="col-12 jp-c-field">
                                    <label for="contact-message">Message *</label>
                                    <textarea class="jp-c-textarea" id="contact-message" placeholder="Write your message here"></textarea>
                                    <div class="field-error" id="contact-message-error" style="display:none;"></div>
                                </div>
                                <div class="col-12">
                                    <button type="button" id="contact-submit" class="jp-c-btn">
                                        <span class="jp-c-spin" aria-hidden="true"></span>
                                        <span class="jp-c-btn-label">Send Message</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-12 col-lg-5">

                    <div class="jp-c-info" data-aos="fade-up" data-aos-delay="100">
                        <span class="jp-c-ico"><i class="fa fa-map-marker" aria-hidden="true"></i></span>
                        <div>
                            <h3>Address</h3>
                            <p>{{ $contactSettings->address ?: 'Address not set yet.' }}</p>
                        </div>
                    </div>

                    <div class="jp-c-info" data-aos="fade-up" data-aos-delay="150">
                        <span class="jp-c-ico"><i class="fa fa-phone" aria-hidden="true"></i></span>
                        <div>
                            <h3>Phone</h3>
                            <p>
                                @if ($phoneRaw !== '')
                                    <a href="tel:{{ $phoneHref }}">{{ $phoneRaw }}</a>
                                @else
                                    Phone not set yet.
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($waDigits !== '')
                        <div class="jp-c-info" data-aos="fade-up" data-aos-delay="200">
                            <span class="jp-c-ico"><i class="fa fa-whatsapp" aria-hidden="true"></i></span>
                            <div>
                                <h3>WhatsApp</h3>
                                <p><a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener">{{ $contactSettings->whatsapp }}</a></p>
                            </div>
                        </div>
                    @endif

                    <div class="jp-c-info" data-aos="fade-up" data-aos-delay="250">
                        <span class="jp-c-ico"><i class="fa fa-envelope-o" aria-hidden="true"></i></span>
                        <div>
                            <h3>Email</h3>
                            <p>
                                @if ($contactSettings->email)
                                    <a href="mailto:{{ $contactSettings->email }}">{{ $contactSettings->email }}</a>
                                @else
                                    Email not set yet.
                                @endif
                            </p>
                        </div>
                    </div>

                    <div data-aos="fade-up" data-aos-delay="300">
                        @include('storefront.partials.legal-details')
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- ================= MAP ================= --}}
    @if ($contactSettings->map_url)
        <div class="jp-c-map" data-aos="fade-up">
            <div class="container">
                <div class="jp-c-mapbox">
                    <iframe class="contact-map" src="{{ $contactSettings->map_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map showing {{ $tradingName ?: config('app.name') }}"></iframe>
                </div>
            </div>
        </div>
    @endif

    {{-- ================= LEGAL LINE (always visible at the bottom of the page) ================= --}}
    <div class="container">
        @include('storefront.partials.legal-details', ['variant' => 'strip'])
    </div>

</div>
@endsection

@push('scripts')
<script>
(function ($) {
    "use strict";

    var $btn    = $('#contact-submit');
    var $label  = $btn.find('.jp-c-btn-label');
    var idleTxt = $label.text();

    function showFieldError(id, message) {
        $('#' + id).addClass('is-invalid');
        $('#' + id + '-error').text(message).show();
    }

    function clearFieldErrors() {
        $('.jp-contact .is-invalid').removeClass('is-invalid');
        $('.field-error').hide().text('');
    }

    $('#contact-submit').on('click', function () {

        clearFieldErrors();
        $('#contact-success').hide();
        $('#contact-error').hide();

        const name = $('#contact-name').val().trim();
        const email = $('#contact-email').val().trim();
        const subject = $('#contact-subject').val().trim();
        const message = $('#contact-message').val().trim();

        let hasError = false;

        if (name === '') { showFieldError('contact-name', 'Please enter your name.'); hasError = true; }
        if (email === '') {
            showFieldError('contact-email', 'Please enter your email.'); hasError = true;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showFieldError('contact-email', 'Please enter a valid email.'); hasError = true;
        }
        if (subject === '') { showFieldError('contact-subject', 'Please enter a subject.'); hasError = true; }
        if (message === '') { showFieldError('contact-message', 'Please enter a message.'); hasError = true; }

        if (hasError) return;

        $btn.prop('disabled', true).addClass('is-loading');
        $label.text('Sending...');

        fetch('{{ route('storefront.contact.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            body: JSON.stringify({ name, email, subject, message })
        })
        .then(function (response) {
            if (!response.ok) {
                return response.json().then(function (err) {
                    throw new Error(err.message || 'Something went wrong. Please try again.');
                });
            }
            return response.json();
        })
        .then(function (data) {
            $('#contact-success').text(data.message || 'Thank you. Your message has been sent.').show();
            $('#contact-form')[0].reset();
        })
        .catch(function (error) {
            $('#contact-error').text(error.message).show();
        })
        .finally(function () {
            $btn.prop('disabled', false).removeClass('is-loading');
            $label.text(idleTxt);
        });

    });

})(jQuery);
</script>
@endpush
