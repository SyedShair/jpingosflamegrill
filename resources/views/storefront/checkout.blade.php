@php
    // Minimum order set in Admin > Settings. 0 = no minimum.
    $minimumOrder = (float) (\App\Models\Setting::current()->minimum_order ?? 0);
    $belowMinimum = $minimumOrder > 0 && round((float) $cartSubtotal, 2) < round($minimumOrder, 2);

    // Company details shown on this page (defaults = Companies House record; see config/business.php).
    $bizSettings = \App\Models\Setting::current();
    $bizLegal    = config('business.legal_name', "Jpingo's Flame Grill Limited");
    $bizTrading  = config('business.trading_name', "Jpingo's Flame Grill");
    $bizNumber   = config('business.company_number', '13484768');
    $bizIn       = config('business.registered_in', 'England and Wales');
    $bizOffice   = config('business.registered_office', '18 Eton Grove, Nottingham, England, NG8 1FT');
    // Apostrophes are written as a plain ' (not &#039;) so the name reads exactly as registered, even to simple page scanners.
    $bizHtml     = fn ($v) => htmlspecialchars((string) $v, ENT_NOQUOTES, 'UTF-8');

    // Official card-scheme logos, if you have put them in public/images/cards/ (same files the footer uses).
    $bizCardLogos = [];
    foreach (['visa' => 'Visa', 'mastercard' => 'Mastercard', 'amex' => 'American Express'] as $file => $label) {
        foreach (['svg', 'png'] as $ext) {
            if (file_exists(public_path("images/cards/{$file}.{$ext}"))) {
                $bizCardLogos[] = ['src' => asset("images/cards/{$file}.{$ext}"), 'label' => $label];
                break;
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Safety nets so the checkout is always served securely (lock icon):
         1) any http:// request is sent to https://   2) any http:// file the page asks for is upgraded to https:// --}}
    <script>
        if (location.protocol === 'http:' && !/^(localhost|127\.|\[::1\])/.test(location.hostname)) {
            location.replace('https://' + location.host + location.pathname + location.search + location.hash);
        }
    </script>
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <title>Checkout | {{ $bizTrading }}</title>
    <link rel="shortcut icon" href="{{ asset('storefront/assets/images/favicon.ico') }}">

    <link rel="stylesheet" href="{{ asset('storefront/assets/css/vendor.min.css') }}">
    <link rel="stylesheet" href="{{ asset('storefront/assets/css/plugins.min.css') }}">
    <link rel="stylesheet" href="{{ asset('storefront/assets/css/style.min.css') }}">

    <style>
        .checkout-page {
            --green: #1a9c5c;
            --charcoal: #1A1A1A;
            --line: #e5e5e5;
            --muted: #6b7280;
            --error: #b22b40;
            background: #fff;
            padding: 60px 0;
        }

        .checkout-page .checkout-breadcrumb {
            text-align: center;
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 32px;
        }

        .checkout-page .checkout-breadcrumb .active {
            color: var(--charcoal);
            font-weight: 700;
        }

        .checkout-page .checkout-breadcrumb i {
            margin: 0 8px;
            font-size: 11px;
        }

        .checkout-page .checkout-login-note {
            font-size: 14px;
            color: var(--muted);
        }

        .checkout-page .checkout-login-note a {
            color: var(--green);
            font-weight: 700;
        }

        .checkout-page .checkout-section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--charcoal);
            margin-bottom: 16px;
        }

        .checkout-page .form-control,
        .checkout-page .form-select {
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 14px 16px;
            font-size: 15px;
            margin-bottom: 6px;
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        .checkout-page .form-control:focus,
        .checkout-page .form-select:focus {
            border-color: var(--green);
            box-shadow: 0 0 0 0.2rem rgba(26, 156, 92, .15);
        }

        @keyframes field-shake {
            10%, 90% { transform: translateX(-1px); }
            20%, 80% { transform: translateX(2px); }
            30%, 50%, 70% { transform: translateX(-4px); }
            40%, 60% { transform: translateX(4px); }
        }

        .checkout-page .form-control.border-color,
        .checkout-page .form-select.border-color {
            border-color: var(--error);
            animation: field-shake .4s ease;
        }

        .checkout-page .field-error {
            display: block;
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            color: var(--error);
            font-size: 13px;
            margin-bottom: 0;
            transition: max-height .25s ease, opacity .2s ease, margin-bottom .25s ease;
        }

        .checkout-page .field-error.show {
            max-height: 24px;
            opacity: 1;
            margin-bottom: 10px;
        }

        .checkout-page .form-row {
            display: flex;
            gap: 14px;
        }

        .checkout-page .form-row > div {
            flex: 1 1 50%;
        }

        .checkout-page .field-hint {
            font-size: 13px;
            font-style: italic;
            color: var(--muted);
            margin-bottom: 14px;
        }

        .checkout-page .delivery-check-inline {
            font-size: 13px;
            font-weight: 600;
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            margin-bottom: 0;
            transition: max-height .25s ease, opacity .2s ease, margin-bottom .25s ease;
        }

        .checkout-page .delivery-check-inline.show {
            max-height: 24px;
            opacity: 1;
            margin-bottom: 10px;
        }

        .checkout-page .delivery-check-inline.is-available { color: var(--green); }
        .checkout-page .delivery-check-inline.is-unavailable { color: var(--error); }
        .checkout-page .delivery-check-inline.is-checking { color: var(--muted); }

        .checkout-page .form-check {
            margin-bottom: 18px;
        }

        .checkout-page .form-check-input:checked {
            background-color: var(--green);
            border-color: var(--green);
        }

        .checkout-page .form-check-label {
            color: var(--muted);
            font-size: 14px;
        }

        .checkout-page .checkout-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .checkout-page .checkout-return-link {
            color: var(--charcoal);
            font-size: 14px;
            font-weight: 600;
        }

        .checkout-page .checkout-return-link i {
            margin-right: 6px;
        }

        .checkout-page .checkout-continue-btn {
            background: var(--charcoal);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 15px 32px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .02em;
            font-size: 14px;
            transition: background .2s ease, opacity .2s ease;
        }

        .checkout-page .checkout-continue-btn:hover:not(:disabled) {
            background: var(--green);
        }

        .checkout-page .checkout-continue-btn:disabled {
            opacity: .5;
            cursor: not-allowed;
            background: var(--muted);
        }

        .checkout-page .checkout-footer-policies {
            list-style: none;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            padding: 0;
            margin: 32px 0 0;
            border-top: 1px solid var(--line);
            padding-top: 20px;
        }

        .checkout-page .checkout-footer-policies a {
            font-size: 13px;
            color: var(--muted);
        }

        .checkout-page .checkout-footer-policies a:hover {
            color: var(--charcoal);
        }

        /* =========================================================
           FULFILMENT METHOD (Delivery / Pickup / Pre-Order)
        ========================================================== */

        .checkout-page .fulfilment-toggle {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }

        .checkout-page .fulfilment-option {
            flex: 1;
            position: relative;
        }

        .checkout-page .fulfilment-option input {
            position: absolute;
            opacity: 0;
            inset: 0;
            margin: 0;
            cursor: pointer;
        }

        .checkout-page .fulfilment-option label {
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 14px 16px;
            font-weight: 600;
            font-size: 14px;
            color: var(--charcoal);
            cursor: pointer;
            transition: border-color .2s ease, background .2s ease;
        }

        .checkout-page .fulfilment-option label i {
            font-size: 16px;
            color: var(--muted);
        }

        .checkout-page .fulfilment-option input:checked + label {
            border-color: var(--green);
            background: #f0f9f4;
        }

        .checkout-page .fulfilment-option input:focus-visible + label {
            outline: 2px solid var(--green);
            outline-offset: 2px;
        }

        .checkout-page .fulfilment-option input:checked + label i {
            color: var(--green);
        }

        .checkout-page .pickup-note {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #f7f7f8;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 14px 16px;
            font-size: 13.5px;
            color: var(--muted);
            margin-bottom: 20px;
        }

        .checkout-page .pickup-note i {
            color: var(--green);
            margin-top: 2px;
        }

        .checkout-page .pickup-note strong {
            color: var(--charcoal);
        }

        .checkout-page .delivery-area-note {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f0f9f4;
            border: 1px solid #cdeadb;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 13.5px;
            color: #146c40;
            margin-bottom: 20px;
        }

        .checkout-page .delivery-area-note i {
            font-size: 16px;
        }

        /* =========================================================
           PRE-ORDER FIELDS
        ========================================================== */

        .checkout-page .preorder-note {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #fdf6e9;
            border: 1px solid #f0dca3;
            border-radius: 8px;
            padding: 14px 16px;
            font-size: 13.5px;
            color: #7a5c12;
            margin-bottom: 20px;
        }

        .checkout-page .preorder-note i {
            color: #c99a1f;
            margin-top: 2px;
        }

        /* =========================================================
           MINIMUM ORDER
        ========================================================== */

        .checkout-page .minimum-order-note {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #fdf0f2;
            border: 1px solid #f1c6cd;
            border-radius: 8px;
            padding: 14px 16px;
            font-size: 13.5px;
            color: var(--error);
            margin-bottom: 20px;
        }

        .checkout-page .minimum-order-note i {
            margin-top: 2px;
        }

        .checkout-page .minimum-order-note a {
            color: var(--charcoal);
            font-weight: 700;
            text-decoration: underline;
        }

        .checkout-page .checkout-continue-btn.is-blocked,
        .checkout-page .checkout-continue-btn.is-blocked:hover {
            opacity: .5;
            cursor: not-allowed;
            background: var(--muted);
        }

        /* =========================================================
           PAYMENT METHOD
        ========================================================== */

        .checkout-page .payment-toggle {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }

        .checkout-page .payment-option {
            flex: 1;
            position: relative;
        }

        .checkout-page .payment-option input {
            position: absolute;
            opacity: 0;
            inset: 0;
            margin: 0;
            cursor: pointer;
        }

        .checkout-page .payment-option input:disabled {
            cursor: not-allowed;
        }

        .checkout-page .payment-option label {
            display: flex;
            flex-direction: column;
            gap: 2px;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 14px 16px;
            cursor: pointer;
            transition: border-color .2s ease, background .2s ease, opacity .2s ease;
        }

        .checkout-page .payment-option label .payment-option-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 14px;
            color: var(--charcoal);
        }

        .checkout-page .payment-option label .payment-option-title i {
            font-size: 16px;
            color: var(--muted);
        }

        .checkout-page .payment-option label .payment-option-sub {
            font-size: 12px;
            color: var(--muted);
            margin-left: 26px;
        }

        .checkout-page .payment-option input:checked + label {
            border-color: var(--green);
            background: #f0f9f4;
        }

        .checkout-page .payment-option input:checked + label .payment-option-title i {
            color: var(--green);
        }

        .checkout-page .payment-option input:disabled + label {
            opacity: .55;
            background: #f7f7f8;
        }

        .checkout-page .payment-option input:focus-visible + label {
            outline: 2px solid var(--green);
            outline-offset: 2px;
        }

        .checkout-page .payment-option-badge {
            display: inline-block;
            background: var(--line);
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            padding: 2px 8px;
            border-radius: 20px;
            margin-left: auto;
        }

        /* =========================================================
           ORDER SUMMARY
        ========================================================== */

        .checkout-page .order-summary-toggle {
            display: none;
            align-items: center;
            justify-content: space-between;
            background: #f7f7f8;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 20px;
            color: var(--charcoal);
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
        }

        .checkout-page .order-summary-toggle .toggle-label-show {
            display: inline;
        }

        .checkout-page .order-summary-toggle .toggle-label-hide {
            display: none;
        }

        .checkout-page .order-summary-toggle[aria-expanded="true"] .toggle-label-show {
            display: none;
        }

        .checkout-page .order-summary-toggle[aria-expanded="true"] .toggle-label-hide {
            display: inline;
        }

        .checkout-page .order-summary-toggle i.fa-angle-down {
            transition: transform .2s ease;
            margin-left: 8px;
        }

        .checkout-page .order-summary-toggle[aria-expanded="true"] i.fa-angle-down {
            transform: rotate(180deg);
        }

        .checkout-page .order-summary {
            background: #f7f7f8;
            border-radius: 12px;
            padding: 28px;
            height: 100%;
        }

        .checkout-page .summary-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 20px;
        }

        .checkout-page .summary-item-thumb {
            position: relative;
            flex-shrink: 0;
            width: 64px;
            height: 64px;
        }

        .checkout-page .summary-item-thumb-img {
            width: 100%;
            height: 100%;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--line);
            background: #fff;
        }

        .checkout-page .summary-item-thumb-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        @keyframes badge-pop {
            from { transform: scale(0); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .checkout-page .summary-item-thumb .qty-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #6b7280;
            color: #fff;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            z-index: 2;
            box-shadow: 0 1px 3px rgba(0,0,0,.2);
            animation: badge-pop .3s ease;
        }

        .checkout-page .summary-item-name {
            flex: 1;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--charcoal);
            line-height: 1.4;
        }

        .checkout-page .summary-item-deal,
        .checkout-page .summary-item-options {
            display: block;
            font-size: 11px;
            font-weight: 500;
            text-transform: none;
            color: var(--muted);
            margin-top: 2px;
            line-height: 1.4;
        }

        .checkout-page .summary-item-extra-price {
            color: var(--error);
            font-weight: 700;
        }

        .checkout-page .summary-item-price {
            font-size: 14px;
            font-weight: 600;
            color: var(--charcoal);
            white-space: nowrap;
        }

        .checkout-page .summary-totals {
            border-top: 1px solid var(--line);
            padding-top: 18px;
            margin-top: 6px;
        }

        .checkout-page .summary-totals-row {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: var(--charcoal);
            margin-bottom: 12px;
        }

        .checkout-page .summary-totals-row.muted-value span:last-child {
            color: var(--muted);
            font-size: 13px;
        }

        .checkout-page .summary-total-final {
            border-top: 1px solid var(--line);
            padding-top: 14px;
            margin-top: 4px;
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            font-size: 15px;
            font-weight: 700;
            color: var(--charcoal);
        }

        .checkout-page .summary-total-final .amount {
            font-size: 20px;
        }

        @media (max-width: 991px) {
            .checkout-page .order-summary-toggle {
                display: flex;
            }

            .checkout-page .order-summary-collapse-wrap {
                display: none;
                margin-bottom: 32px;
            }

            .checkout-page .order-summary-collapse-wrap.show {
                display: block;
            }
        }

        @media (min-width: 992px) {
            .checkout-page .order-summary-collapse-wrap {
                display: block !important;
            }
        }

        /* Small phones: tighter page, stacked option cards */
        @media (max-width: 575.98px) {
            .checkout-page { padding: 28px 0; }
            .checkout-page .checkout-section-title { font-size: 18px; }
            .checkout-page .fulfilment-toggle,
            .checkout-page .payment-toggle { flex-direction: column; gap: 10px; }
            .checkout-page .form-row { flex-direction: column; gap: 0; }
            .checkout-page .checkout-actions { flex-direction: column-reverse; align-items: stretch; }
            .checkout-page .checkout-continue-btn { width: 100%; }
            .checkout-page .checkout-return-link { text-align: center; }
            .checkout-page .order-summary { padding: 20px; }
        }

        /* =========================================================
           FULL-SCREEN PRELOADER
        ========================================================== */

        .page-preloader {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 18px;
            padding: 24px;
            text-align: center;
            background: rgba(255, 255, 255, .55);
            -webkit-backdrop-filter: blur(8px) saturate(120%);
            backdrop-filter: blur(8px) saturate(120%);
            opacity: 0;
            transition: opacity .25s ease;
        }

        @supports not ((backdrop-filter: blur(8px)) or (-webkit-backdrop-filter: blur(8px))) {
            .page-preloader { background: rgba(255, 255, 255, .92); }
        }

        .page-preloader.show {
            display: flex;
            opacity: 1;
        }

        @keyframes pp-spin { to { transform: rotate(360deg); } }

        .page-preloader .pp-spinner {
            width: 54px;
            height: 54px;
            border: 4px solid rgba(26, 156, 92, .18);
            border-top-color: #1a9c5c;
            border-radius: 50%;
            animation: pp-spin .8s linear infinite;
        }

        .page-preloader .pp-text {
            font-size: 16px;
            font-weight: 700;
            color: #1A1A1A;
        }

        .page-preloader .pp-sub {
            font-size: 13px;
            color: #6b7280;
            margin-top: -10px;
        }

        body.preloader-open {
            overflow: hidden;
        }

        @media (prefers-reduced-motion: reduce) {
            .page-preloader .pp-spinner { animation-duration: 2.4s; }
            .page-preloader { transition: none; }
        }

        /* =========================================================
           CARD PAYMENT MODAL (Dojo): centred card on desktop,
           bottom sheet on phones
        ========================================================== */

        .checkout-page #checkout-info-form.is-locked {
            pointer-events: none;
        }

        .cm {
            --green: #1a9c5c;
            --green-dark: #148048;
            --charcoal: #1A1A1A;
            --line: #e5e5e5;
            --muted: #6b7280;
            --error: #b22b40;
            position: fixed;
            inset: 0;
            z-index: 8000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(20, 16, 14, .55);
            -webkit-backdrop-filter: blur(6px);
            backdrop-filter: blur(6px);
        }

        .cm.is-open {
            display: flex;
            animation: cm-fade .25s ease;
        }

        .cm-dialog {
            width: 100%;
            max-width: 480px;
            max-height: 92vh;
            max-height: 92dvh;
            display: flex;
            flex-direction: column;
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .35);
            outline: none;
            animation: cm-pop .32s cubic-bezier(.2, .8, .2, 1);
        }

        .cm-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 18px 20px;
            color: #fff;
            background: linear-gradient(135deg, #1A1A1A, #2c2c2c);
        }

        .cm-icon {
            flex: 0 0 38px;
            height: 38px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: var(--green);
            color: #fff;
            font-size: 15px;
        }

        .cm-head-text { flex: 1; min-width: 0; }
        .cm-title { font-size: 16px; font-weight: 700; line-height: 1.2; }
        .cm-sub { font-size: 12px; color: rgba(255, 255, 255, .65); margin-top: 2px; }

        .cm-close {
            flex: 0 0 36px;
            height: 36px;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, .12);
            color: #fff;
            font-size: 15px;
            cursor: pointer;
            transition: background .2s ease;
        }

        .cm-close:hover:not(:disabled) { background: rgba(255, 255, 255, .24); }
        .cm-close:disabled { opacity: .4; cursor: not-allowed; }

        .cm-amount {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            padding: 16px 22px;
            background: #f0f9f4;
            border-bottom: 1px solid #cdeadb;
            color: #146c40;
            font-size: 14px;
            font-weight: 600;
        }

        .cm-amount strong {
            font-size: 26px;
            color: var(--charcoal);
            letter-spacing: -.01em;
        }

        .cm-body {
            flex: 1 1 auto;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding: 20px 22px 8px;
        }

        .cm #dojo-card {
            min-height: 130px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 14px;
        }

        .cm-errors {
            color: var(--error);
            font-size: 13px;
            margin-top: 10px;
            min-height: 4px;
        }

        .cm-errors ul { margin: 0; padding-left: 18px; }

        .cm-foot {
            padding: 14px 22px calc(18px + env(safe-area-inset-bottom, 0px));
            background: #fafafa;
            border-top: 1px solid var(--line);
        }

        .cm-pay {
            width: 100%;
            height: 52px;
            border: 0;
            border-radius: 12px;
            background: var(--green);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: .02em;
            cursor: pointer;
            transition: background .2s ease, transform .1s ease;
        }

        .cm-pay:hover:not(:disabled) { background: var(--green-dark); }
        .cm-pay:active:not(:disabled) { transform: scale(.99); }
        .cm-pay:disabled { opacity: .6; cursor: not-allowed; }

        .cm-edit {
            display: block;
            margin: 10px auto 0;
            padding: 8px 12px;
            background: none;
            border: 0;
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
            text-decoration: underline;
            cursor: pointer;
        }

        .cm-edit:hover:not(:disabled) { color: var(--charcoal); }
        .cm-edit:disabled { opacity: .4; cursor: not-allowed; }

        .cm-note {
            margin: 8px 0 0;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
            line-height: 1.5;
        }

        .cm-note i { color: var(--green); margin-right: 4px; }

        body.cm-lock { overflow: hidden; }

        @keyframes cm-fade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes cm-pop { from { opacity: 0; transform: translateY(14px) scale(.97); } to { opacity: 1; transform: none; } }
        @keyframes cm-sheet { from { transform: translateY(100%); } to { transform: none; } }

        /* Phones: bottom sheet */
        @media (max-width: 575.98px) {
            .cm { align-items: flex-end; padding: 0; }

            .cm-dialog {
                max-width: none;
                max-height: 94vh;
                max-height: 94dvh;
                border-radius: 20px 20px 0 0;
                animation: cm-sheet .35s cubic-bezier(.2, .8, .2, 1);
            }

            .cm-head { padding: 16px; }
            .cm-amount { padding: 14px 18px; }
            .cm-amount strong { font-size: 24px; }
            .cm-body { padding: 16px 18px 6px; }
            .cm-foot { padding-left: 18px; padding-right: 18px; }
        }

        /* Short landscape phones: full screen */
        @media (max-height: 520px) {
            .cm { align-items: stretch; padding: 0; }

            .cm-dialog {
                max-height: 100vh;
                max-height: 100dvh;
                border-radius: 0;
                max-width: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .cm.is-open, .cm-dialog { animation: none; }
        }

        /* Toasts always sit above the payment window and its blurred backdrop,
           whatever the cached toast file says. */
        .jpt-wrap { z-index: 2147483000 !important; }

        /* While the bank's 3D Secure / OTP screen is open, our payment window
           stays visible behind it (the bank screen is raised above it by the
           script below), so verification feels like part of the same window. */
        .cm.is-processing { z-index: 1000; }

        /* The bank's 3D Secure / OTP screen is added to the page by Dojo, at the
           bottom of the page, and its contents belong to Dojo/the bank so they
           can't be restyled. The script tags it, and here it is shown as the
           lower part of a branded panel: our own title bar sits on top of it,
           in the same spot as the payment window (bottom sheet on phones). */
        :root {
            --bank-w: min(480px, calc(100vw - 32px));
            --bank-h: min(640px, calc(100vh - 32px));
            --bank-hh: 104px;
        }

        @supports (height: 100dvh) {
            :root { --bank-h: min(640px, calc(100dvh - 32px)); }
        }

        .jp-bank-screen {
            display: none !important;
            position: fixed !important;
            z-index: 2147482000 !important;
            left: calc(50% - var(--bank-w) / 2) !important;
            top: calc(50% - var(--bank-h) / 2 + var(--bank-hh)) !important;
            right: auto !important;
            bottom: auto !important;
            transform: none !important;
            width: var(--bank-w) !important;
            height: calc(var(--bank-h) - var(--bank-hh)) !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            border: 0 !important;
            border-radius: 0 0 20px 20px !important;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .45) !important;
            overflow: auto !important;
            -webkit-overflow-scrolling: touch;
        }

        .jp-bank-screen.jp-bank-ready { display: block !important; }

        .jp-bank-screen iframe {
            display: block !important;
            width: 100% !important;
            height: 100% !important;
            min-height: 0 !important;
            border: 0 !important;
            background: #fff;
        }

        .bank-head {
            display: none;
            position: fixed;
            left: calc(50% - var(--bank-w) / 2);
            top: calc(50% - var(--bank-h) / 2);
            width: var(--bank-w);
            height: var(--bank-hh);
            box-sizing: border-box;
            flex-direction: column;
            overflow: hidden;
            border-radius: 20px 20px 0 0;
            box-shadow: 0 -10px 40px rgba(0, 0, 0, .25);
        }

        .bank-head-top {
            flex: 1 1 auto;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 20px;
            color: #fff;
            background: linear-gradient(135deg, #1A1A1A, #2c2c2c);
        }

        .bank-head-top .cm-head-text { flex: 1; min-width: 0; }
        .bank-head-top strong { font-size: 20px; letter-spacing: -.01em; white-space: nowrap; }

        .bank-head-strip {
            flex: 0 0 38px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 20px;
            background: #f0f9f4;
            border-bottom: 1px solid #cdeadb;
            color: #146c40;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .cm.is-verifying .bank-head { display: flex; }

        .cm.is-verifying .cm-dialog {
            opacity: 0;
            pointer-events: none;
        }

        @media (max-width: 575.98px) {
            :root {
                --bank-w: 100vw;
                --bank-h: min(92vh, 680px);
                --bank-hh: 98px;
            }

            @supports (height: 100dvh) {
                :root { --bank-h: min(92dvh, 680px); }
            }

            .jp-bank-screen {
                left: 0 !important;
                top: auto !important;
                bottom: 0 !important;
                border-radius: 0 !important;
            }

            .bank-head {
                left: 0;
                top: auto;
                bottom: calc(var(--bank-h) - var(--bank-hh));
            }

            .bank-head-top,
            .bank-head-strip { padding-left: 16px; padding-right: 16px; }

            .bank-head-top strong { font-size: 18px; }
        }

        /* Dojo's card fields use the full width of the window */
        .cm #dojo-card iframe { width: 100% !important; max-width: 100% !important; }

        @media (max-width: 575.98px) {
            .jp-bank-screen {
                top: auto !important;
                bottom: 0 !important;
                left: 0 !important;
                transform: none !important;
                width: 100vw !important;
                height: min(92vh, 680px) !important;
                height: min(92dvh, 680px) !important;
                border-radius: 20px 20px 0 0 !important;
            }
        }

        /* Google address suggestions under the Delivery Address box */
        .checkout-page .addr-wrap { position: relative; }

        .checkout-page .addr-suggest {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% - 4px);
            z-index: 30;
            margin: 0;
            padding: 6px;
            list-style: none;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 10px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, .14);
            max-height: 300px;
            overflow-y: auto;
        }

        .checkout-page .addr-suggest li {
            padding: 10px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.35;
            color: var(--charcoal);
        }

        .checkout-page .addr-suggest li small {
            display: block;
            font-weight: 400;
            font-size: 12px;
            color: var(--muted);
        }

        .checkout-page .addr-suggest li:hover,
        .checkout-page .addr-suggest li.is-active { background: #f0f9f4; }

        .checkout-page .addr-suggest li.addr-powered {
            cursor: default;
            background: none;
            text-align: right;
            font-size: 11px;
            font-weight: 500;
            color: var(--muted);
            padding: 4px 8px 0;
        }

        /* =========================================================
           SECURE BAR + COMPANY DETAILS (payment-provider review)
        ========================================================== */

        .secure-bar {
            background: #1A1A1A;
            color: #fff;
        }

        .secure-bar .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-top: 12px;
            padding-bottom: 12px;
        }

        .secure-bar-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #fff;
            font-weight: 700;
            font-size: 16px;
            text-decoration: none;
        }

        .secure-bar-brand img { max-height: 34px; width: auto; }

        .secure-bar-lock {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #9be3b6;
            white-space: nowrap;
        }

        .checkout-page .checkout-legal {
            margin-top: 22px;
            font-size: 12.5px;
            line-height: 1.7;
            color: var(--muted);
        }

        .checkout-page .checkout-legal strong { color: var(--charcoal); }

        .checkout-page .checkout-secure-line {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            font-size: 12.5px;
            color: var(--muted);
        }

        .checkout-page .checkout-secure-line i { color: var(--green); }

        .checkout-page .checkout-cards {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin: 16px 0 0;
            padding: 0;
            list-style: none;
        }

        .checkout-page .checkout-cards li {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 58px;
            height: 38px;
            padding: 5px 7px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 6px;
        }

        .checkout-page .checkout-cards img { max-width: 100%; max-height: 100%; object-fit: contain; }

        @media (max-width: 575.98px) {
            .secure-bar-brand { font-size: 14px; }
            .secure-bar-lock { font-size: 12px; }
        }
    </style>
</head>
<body>

<div class="secure-bar">
    <div class="container">
        <a href="{{ url('/') }}" class="secure-bar-brand">
            @if ($bizSettings->logo)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($bizSettings->logo) }}" alt="{!! $bizHtml($bizTrading) !!}">
            @endif
            <span>{!! $bizHtml($bizTrading) !!}</span>
        </a>
        <span class="secure-bar-lock"><i class="fa fa-lock"></i> Secure checkout</span>
    </div>
</div>

<div class="section checkout-page">
    <div class="container">

        <div class="row">

            <div class="col-lg-7 col-12 order-2 order-lg-1">

                <div
                    class="order-summary-toggle"
                    id="order-summary-toggle"
                    role="button"
                    tabindex="0"
                    aria-expanded="false"
                    aria-controls="order-summary-collapse-wrap"
                >
                    <span>
                        <i class="fa fa-shopping-cart"></i>
                        <span class="toggle-label-show">Show order summary</span>
                        <span class="toggle-label-hide">Hide order summary</span>
                        <i class="fa fa-angle-down"></i>
                    </span>
                    <span class="mobile-summary-total">£{{ number_format($cartSubtotal, 2) }}</span>
                </div>

                <form id="checkout-info-form">

                    @if ($belowMinimum)
                        <div class="minimum-order-note" role="alert">
                            <i class="fa fa-exclamation-circle"></i>
                            <span>
                                The minimum order is <strong>£{{ number_format($minimumOrder, 2) }}</strong>.
                                Add <strong>£{{ number_format($minimumOrder - (float) $cartSubtotal, 2) }}</strong> more to continue.
                                <a href="{{ route('storefront.menu.index') }}">Add more items</a>
                            </span>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="checkout-section-title mb-0">Contact information</div>

                        <div class="checkout-login-note">
                            @auth('customer')
                                Logged in as <strong>{{ $customer->name }}</strong> —
                                <a href="{{ route('storefront.logout') }}">Log out</a>
                            @else
                                Already have an account? <a href="{{ route('storefront.login') }}">Log in</a>
                            @endauth
                        </div>
                    </div>

                    <input type="email" id="checkout-email" class="form-control" placeholder="Email"
                        value="{{ $customer->email ?? '' }}" @if($customer) readonly @endif>
                    <div class="field-error" id="checkout-email-error"></div>

                    <div class="checkout-section-title">How would you like your order?</div>

                    <div class="fulfilment-toggle">

                        <div class="fulfilment-option">
                            <input type="radio" name="fulfilment-method" id="fulfilment-delivery" value="delivery" checked>
                            <label for="fulfilment-delivery">
                                <i class="fa fa-motorcycle"></i>
                                Delivery
                            </label>
                        </div>

                        <div class="fulfilment-option">
                            <input type="radio" name="fulfilment-method" id="fulfilment-pickup" value="pickup">
                            <label for="fulfilment-pickup">
                                <i class="fa fa-store"></i>
                                Pickup
                            </label>
                        </div>

                        <div class="fulfilment-option">
                            <input type="radio" name="fulfilment-method" id="fulfilment-preorder" value="preorder">
                            <label for="fulfilment-preorder">
                                <i class="fa fa-calendar"></i>
                                Pre-Order
                            </label>
                        </div>

                    </div>

                    <div id="delivery-fields">

                        <div class="delivery-area-note">
                            <i class="fa fa-map-marker-alt"></i>
                            <span>We currently deliver within Nottingham only.</span>
                        </div>

                        <div class="form-row">
                            <div>
                                <input type="text" id="checkout-first-name" class="form-control" placeholder="First Name"
                                    value="{{ $customer->first_name ?? '' }}">
                                <div class="field-error" id="checkout-first-name-error"></div>
                            </div>
                            <div>
                                <input type="text" id="checkout-last-name" class="form-control" placeholder="Last Name"
                                    value="{{ $customer->last_name ?? '' }}">
                                <div class="field-error" id="checkout-last-name-error"></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div>
                                <select class="form-select" id="checkout-city">
                                    <option value="nottingham">Nottingham</option>
                                </select>
                                <div class="field-error" id="checkout-city-error"></div>
                            </div>
                            <div>
                                <input type="text" id="checkout-zipcode" class="form-control" placeholder="Postcode" value="{{ $customer->postcode ?? '' }}">
                                <div class="field-error" id="checkout-zipcode-error"></div>
                                <div class="delivery-check-inline" id="checkout-zipcode-result"></div>
                            </div>
                        </div>

                        {{-- Address search (Google Places): suggestions appear as the customer types --}}
                        <div class="addr-wrap">
                            <input type="text" id="checkout-address" class="form-control" placeholder="Delivery Address" autocomplete="off" value="{{ $customer->address ?? '' }}">
                            <ul class="addr-suggest" id="addr-suggest" role="listbox" hidden></ul>
                        </div>
                        <div class="field-error" id="checkout-address-error"></div>
                        <div class="field-hint">*kindly add your complete address in above field</div>

                        <input type="text" id="checkout-apartment" class="form-control" placeholder="Apartment, suite, unit etc. (optional)" value="{{ $customer->apartment ?? '' }}">

                        <input type="text" id="checkout-delivery-notes" class="form-control" placeholder="Delivery notes (optional) — e.g. gate code, floor, landmark">

                    </div>

                    <div id="pickup-fields" style="display: none;">

                        <div class="pickup-note">
                            <i class="fa fa-store"></i>
                            <span>
                                Collect from
                                <strong>{{ config('restaurant.pickup_address', 'our Nottingham location') }}</strong>.
                                We'll text you when your order's ready.
                            </span>
                        </div>

                        <div class="form-row">
                            <div>
                                <input type="text" id="checkout-first-name-pickup" class="form-control" placeholder="First Name">
                                <div class="field-error" id="checkout-first-name-pickup-error"></div>
                            </div>
                            <div>
                                <input type="text" id="checkout-last-name-pickup" class="form-control" placeholder="Last Name">
                                <div class="field-error" id="checkout-last-name-pickup-error"></div>
                            </div>
                        </div>

                    </div>

                    {{-- =================================================
                         PRE-ORDER FIELDS
                    ================================================== --}}

                    <div id="preorder-fields" style="display: none;">

                        <div class="preorder-note">
                            <i class="fa fa-info-circle"></i>
                            <span>Schedule your order for a future date and time.</span>
                        </div>

                        <div class="mb-3">
                            <label for="preorder-type" class="field-hint" style="display:block; font-style: normal; font-weight: 600; color: var(--charcoal);">How would you like it?</label>
                            <select class="form-select" id="preorder-type">
                                <option value="dining">Dining (Reservation)</option>
                                <option value="pickup">Pickup</option>
                                <!-- <option value="delivery">Delivery</option> -->
                            </select>
                        </div>

                        <div class="form-row">
                            <div>
                                <input type="date" id="preorder-date" class="form-control" placeholder="Date">
                                <div class="field-error" id="preorder-date-error"></div>
                            </div>
                            <div>
                                <input type="time" id="preorder-time" class="form-control" placeholder="Time">
                                <div class="field-error" id="preorder-time-error"></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div>
                                <input type="text" id="checkout-first-name-preorder" class="form-control" placeholder="First Name">
                                <div class="field-error" id="checkout-first-name-preorder-error"></div>
                            </div>
                            <div>
                                <input type="text" id="checkout-last-name-preorder" class="form-control" placeholder="Last Name">
                                <div class="field-error" id="checkout-last-name-preorder-error"></div>
                            </div>
                        </div>

                        <div id="preorder-delivery-address" style="display: none;">

                            <div class="form-row">
                                <div>
                                    <select class="form-select" id="preorder-city">
                                        <option value="nottingham">Nottingham</option>
                                    </select>
                                </div>
                                <div>
                                    <input type="text" id="preorder-zipcode" class="form-control" placeholder="Postcode">
                                    <div class="field-error" id="preorder-zipcode-error"></div>
                                </div>
                            </div>

                            <input type="text" id="preorder-address" class="form-control" placeholder="Delivery Address">
                            <div class="field-error" id="preorder-address-error"></div>

                            <input type="text" id="preorder-apartment" class="form-control" placeholder="Apartment, suite, unit etc. (optional)">

                        </div>

                    </div>

                    <input type="text" id="checkout-phone" class="form-control" placeholder="Phone Number">
                    <div class="field-error" id="checkout-phone-error"></div>
                    <div class="field-hint">*Phone number must be like this 07123456789</div>

                    {{-- =================================================
                         PAYMENT METHOD
                         Cash on Delivery is checked by default so the
                         field is always valid. Card opens the secure
                         Dojo payment window after "Continue to Payment".
                    ================================================== --}}

                    <div class="checkout-section-title">Payment Method</div>

                    <div class="payment-toggle">

                        <div class="payment-option">
                            <input type="radio" name="payment-method" id="payment-cod" value="cod" checked>
                            <label for="payment-cod">
                                <span class="payment-option-title">
                                    <i class="fa fa-money-bill-wave"></i>
                                    Cash on Delivery
                                </span>
                                <span class="payment-option-sub">Pay when your order arrives or is collected</span>
                            </label>
                        </div>

                        <div class="payment-option">
                            <input type="radio" name="payment-method" id="payment-card" value="card">
                            <label for="payment-card">
                                <span class="payment-option-title">
                                    <i class="fa fa-credit-card"></i>
                                    Card
                                </span>
                                <span class="payment-option-sub">Pay securely online with your debit or credit card</span>
                            </label>
                        </div>

                    </div>

                    @guest('customer')
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="checkout-save-info">
                            <label class="form-check-label" for="checkout-save-info">
                                Save this information for next time
                            </label>
                        </div>
                    @endguest

                    <div class="checkout-actions">
                        <a href="{{ route('storefront.cart') }}" class="checkout-return-link">
                            <i class="fa fa-chevron-left"></i> Return to cart
                        </a>
                        <button type="button" id="checkout-continue-btn"
                                class="checkout-continue-btn {{ $belowMinimum ? 'is-blocked' : '' }}"
                                @if ($belowMinimum) aria-disabled="true" @endif>
                            Continue to Payment
                        </button>
                    </div>

                </form>

                <ul class="checkout-footer-policies">
                    <li><a href="{{ url('/refund-policy') }}" target="_blank" rel="noopener">Refund policy</a></li>
                    <li><a href="{{ url('/privacy-policy') }}" target="_blank" rel="noopener">Privacy policy</a></li>
                    <li><a href="{{ url('/terms-and-conditions') }}" target="_blank" rel="noopener">Terms and conditions</a></li>
                    <li><a href="{{ url('/contact') }}" target="_blank" rel="noopener">Contact us</a></li>
                </ul>

                <div class="checkout-secure-line">
                    <i class="fa fa-lock"></i>
                    <span>Card payments are processed securely by Dojo. We never see or store your card details.</span>
                </div>

                @if (count($bizCardLogos))
                    <ul class="checkout-cards" aria-label="Accepted payment cards">
                        @foreach ($bizCardLogos as $logo)
                            <li title="{{ $logo['label'] }}"><img src="{{ $logo['src'] }}" alt="{{ $logo['label'] }}" loading="lazy"></li>
                        @endforeach
                    </ul>
                @endif

                <p class="checkout-legal">
                    <strong>{!! $bizHtml($bizLegal) !!}</strong>@if (strcasecmp($bizTrading, $bizLegal) !== 0), trading as {!! $bizHtml($bizTrading) !!}@endif.
                    @if ($bizNumber) Registered in {{ $bizIn }}, company no. {{ $bizNumber }}. @endif
                    @if ($bizOffice) Registered office: {{ $bizOffice }}. @endif
                </p>

            </div>

            <div class="col-lg-5 col-12 order-1 order-lg-2 mb-6 mb-lg-0">

                <div class="order-summary-collapse-wrap" id="order-summary-collapse-wrap">

                    <div class="order-summary">

                        @foreach ($cartItems as $cartItem)

                            <div class="summary-item">

                                <div class="summary-item-thumb">
                                    <div class="summary-item-thumb-img">
                                        <img src="{{ $cartItem->menuItem->image_url }}" alt="{{ $cartItem->menuItem->name }}">
                                    </div>
                                    <span class="qty-badge">{{ $cartItem->quantity }}</span>
                                </div>

                                <div class="summary-item-name">
                                    {{ $cartItem->menuItem->name }}

                                    @if ($cartItem->deal_name)
                                        <span class="summary-item-deal">Deal: {{ $cartItem->deal_name }}</span>
                                    @endif

                                    @if ($cartItem->options->isNotEmpty())
                                        @php
                                            $complimentary = $cartItem->options->filter(fn ($opt) => (float) $opt->price_delta <= 0);
                                            $extras = $cartItem->options->filter(fn ($opt) => (float) $opt->price_delta > 0);
                                        @endphp

                                        @if ($complimentary->isNotEmpty())
                                            <span class="summary-item-options">
                                                {{ $complimentary->pluck('name')->join(', ') }}
                                            </span>
                                        @endif

                                        @if ($extras->isNotEmpty())
                                            <span class="summary-item-options">
                                                @foreach ($extras as $extra)
                                                    {{ $extra->name }} <span class="summary-item-extra-price">+£{{ number_format($extra->price_delta, 2) }}</span>@if (! $loop->last), @endif
                                                @endforeach
                                            </span>
                                        @endif
                                    @endif
                                </div>

                                <div class="summary-item-price">
                                    £{{ number_format($cartItem->line_total, 2) }}
                                </div>

                            </div>

                        @endforeach

                        {{-- Discount / loyalty code --}}
                        <div id="coupon-box" style="margin: 4px 0 18px;">
                            <div style="display:flex; gap:8px;">
                                <input type="text" id="coupon-code" class="form-control" placeholder="Discount code"
                                       autocomplete="off" style="text-transform:uppercase; margin-bottom:0;">
                                <button type="button" id="coupon-apply-btn" class="btn btn-dark"
                                        style="flex:0 0 auto; border-radius:6px; font-weight:700;">Apply</button>
                            </div>
                            <div id="coupon-message" style="display:none; font-size:13px; margin-top:8px;"></div>
                        </div>

                        <div class="summary-totals">

                            <div class="summary-totals-row">
                                <span>Subtotal</span>
                                <span>£{{ number_format($cartSubtotal, 2) }}</span>
                            </div>

                            <div class="summary-totals-row muted-value" id="summary-fulfilment-row">
                                <span>Delivery Fee</span>
                                <span>Calculated at next step</span>
                            </div>

                            <div class="summary-totals-row" id="summary-discount-row" style="display:none;">
                                <span id="summary-discount-label">Discount</span>
                                <span id="summary-discount-value" style="color:#1a9c5c; font-weight:600;"></span>
                            </div>

                        </div>

                        <div class="summary-total-final">
                            <span>Total</span>
                            <span class="amount">£{{ number_format($cartSubtotal, 2) }}</span>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>
</div>

{{-- =========================================================
     CARD PAYMENT MODAL (Dojo)
     Opens after "Continue to Payment" when Card is chosen.
     Centred card on desktop, bottom sheet on phones.
========================================================== --}}
<div class="cm" id="card-panel" role="dialog" aria-modal="true" aria-labelledby="cm-title" aria-hidden="true">
    <div class="cm-dialog" tabindex="-1">

        <div class="cm-head">
            <div class="cm-icon"><i class="fa fa-lock"></i></div>
            <div class="cm-head-text">
                <div class="cm-title" id="cm-title">Secure card payment</div>
                <div class="cm-sub" id="cm-order">Powered by Dojo</div>
            </div>
            <button type="button" class="cm-close" id="card-close-btn" aria-label="Close and edit details">
                <i class="fa fa-times"></i>
            </button>
        </div>

        <div class="cm-amount">
            <span>Total to pay</span>
            <strong id="cm-amount">£0.00</strong>
        </div>

        <div class="cm-body">
            <div id="dojo-card"></div>
            <div id="card-errors" class="cm-errors" role="alert"></div>
        </div>

        <div class="cm-foot">
            <button type="button" id="card-pay-btn" class="cm-pay">Pay</button>
            <button type="button" id="card-edit-btn" class="cm-edit">Edit details</button>
            <p class="cm-note">
                <i class="fa fa-shield-alt"></i>
                Your card details go straight into Dojo's secure box and never touch our server.
            </p>
        </div>

    </div>

    {{-- Title bar for the bank's verification (OTP / 3D Secure) screen.
         Shown only while that screen is open; it sits on top of it. --}}
    <div class="bank-head" aria-hidden="true">
        <div class="bank-head-top">
            <div class="cm-icon"><i class="fa fa-shield-alt"></i></div>
            <div class="cm-head-text">
                <div class="cm-title">Verify your payment</div>
                <div class="cm-sub">Enter the code from your bank to finish</div>
            </div>
            <strong id="bank-amount">£0.00</strong>
        </div>
        <div class="bank-head-strip">
            <i class="fa fa-lock"></i>
            <span>Paying {!! $bizHtml($bizTrading) !!} · <span id="bank-order"></span></span>
        </div>
    </div>
</div>

{{-- =========================================================
     FULL-SCREEN PRELOADER
========================================================== --}}
<div class="page-preloader" id="checkout-preloader" role="status" aria-live="polite" aria-hidden="true">
    <div class="pp-spinner"></div>
    <div class="pp-text" id="checkout-preloader-text">Placing your order…</div>
    <div class="pp-sub">Please don't close or refresh this page.</div>
</div>

<script src="{{ asset('storefront/assets/js/vendor.min.js') }}"></script>
<script src="{{ asset('storefront/assets/js/plugins.min.js') }}"></script>
<script src="{{ asset('js/jpingos-toast.js') }}?v={{ @filemtime(public_path('js/jpingos-toast.js')) ?: 1 }}"></script>

<script>
(function ($) {
    "use strict";

    const $toggle = $('#order-summary-toggle');
    const $panel = $('#order-summary-collapse-wrap');
    const $continueBtn = $('#checkout-continue-btn');
    const $zipcode = $('#checkout-zipcode');
    const $zipcodeResult = $('#checkout-zipcode-result');
    const $deliveryFields = $('#delivery-fields');
    const $pickupFields = $('#pickup-fields');
    const $preorderFields = $('#preorder-fields');
    const $preorderType = $('#preorder-type');
    const $preorderDeliveryAddress = $('#preorder-delivery-address');
    const $summaryFulfilmentRow = $('#summary-fulfilment-row');
    const $totalAmountDisplay = $('.summary-total-final .amount');
    const $mobileSummaryTotal = $('.mobile-summary-total');

    const $preloader = $('#checkout-preloader');
    const $preloaderText = $('#checkout-preloader-text');

    const cartSubtotal = parseFloat("{{ (float) $cartSubtotal }}");
    const belowMinimum = @json($belowMinimum);
    const ukPostcodeRegex = /^[A-Z]{1,2}\d[A-Z\d]?\s*\d[A-Z]{2}$/i;

    let deliveryAvailable = true;
    let currentDeliveryFee = null;
    let appliedCouponCode = null;
    let couponDiscount = 0;

    // --- Delivery postcode check state (declared up here so every function below can use it) ---
    let lastCheckedPostcode = null;   // postcode we last got an answer for
    let pendingPostcode = null;       // postcode being checked right now
    let pendingPromise = null;
    let checkSeq = 0;                 // ignores out-of-date responses
    let verifyOnce = false;           // stops the Continue click re-checking in a loop

    const normalisePostcode = pc => pc.replace(/\s+/g, '').toUpperCase();

    /* =========================================================
        PRELOADER
    ========================================================== */

    function showPreloader(message) {
        if (message) {
            $preloaderText.text(message);
        }
        $preloader.addClass('show').attr('aria-hidden', 'false');
        $('body').addClass('preloader-open');
    }

    function hidePreloader() {
        $preloader.removeClass('show').attr('aria-hidden', 'true');
        $('body').removeClass('preloader-open');
    }

    $(window).on('pageshow', function (e) {
        if (e.originalEvent && e.originalEvent.persisted) {
            hidePreloader();
            $continueBtn.prop('disabled', false).text('Continue to Payment');
        }
    });

    (function setMinPreorderDate() {
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        $('#preorder-date').attr('min', `${yyyy}-${mm}-${dd}`);
    })();

    $toggle.on('click keypress', function (e) {
        if (e.type === 'keypress' && e.which !== 13 && e.which !== 32) {
            return;
        }

        const expanded = $toggle.attr('aria-expanded') === 'true';

        $toggle.attr('aria-expanded', String(!expanded));
        $panel.toggleClass('show', !expanded);
    });

    function showFieldError($field, $error, message) {
        $field.removeClass('border-color');
        void $field[0].offsetWidth; // force reflow
        $field.addClass('border-color');

        $error.text(message).addClass('show');

        $field.one('input change', function () {
            $field.removeClass('border-color');
            $error.removeClass('show');
        });
    }

    function fulfilmentMethod() {
        return $('input[name="fulfilment-method"]:checked').val();
    }

    function isPickup() {
        return fulfilmentMethod() === 'pickup';
    }

    function isPreOrder() {
        return fulfilmentMethod() === 'preorder';
    }

    function updateSummaryTotals() {
        let finalTotal = cartSubtotal;

        if (isPreOrder()) {
            const label = $preorderType.val() === 'delivery' ? 'Pre-Order (Delivery)'
                : $preorderType.val() === 'pickup' ? 'Pre-Order (Pickup)'
                : 'Pre-Order (Dining)';
            $summaryFulfilmentRow.html(`<span>${label}</span><span>Scheduled</span>`);
        } else if (isPickup()) {
            $summaryFulfilmentRow.html('<span>Pickup</span><span>Free</span>');
        } else {
            if (currentDeliveryFee !== null && !isNaN(currentDeliveryFee) && deliveryAvailable) {
                finalTotal += currentDeliveryFee;
                $summaryFulfilmentRow.html(`<span>Delivery Fee</span><span>£${currentDeliveryFee.toFixed(2)}</span>`);
            } else {
                $summaryFulfilmentRow.html('<span>Delivery Fee</span><span>Calculated at next step</span>');
            }
        }

        // Discount code (food subtotal only — the delivery fee is never discounted)
        const $discountRow = $('#summary-discount-row');
        if (appliedCouponCode && couponDiscount > 0) {
            finalTotal = Math.max(0, finalTotal - couponDiscount);
            $('#summary-discount-label').text('Discount (' + appliedCouponCode + ')');
            $('#summary-discount-value').text('−£' + couponDiscount.toFixed(2));
            $discountRow.show();
        } else {
            $discountRow.hide();
        }

        $totalAmountDisplay.text('£' + finalTotal.toFixed(2));
        $mobileSummaryTotal.text('£' + finalTotal.toFixed(2));
    }

    function applyFulfilmentMethod() {
        const method = fulfilmentMethod();

        $deliveryFields.toggle(method === 'delivery');
        $pickupFields.toggle(method === 'pickup');
        $preorderFields.toggle(method === 'preorder');

        if (method === 'delivery') {
            $continueBtn.prop('disabled', !deliveryAvailable);
        } else {
            $continueBtn.prop('disabled', false);
        }

        updateSummaryTotals();

        $deliveryFields.add($pickupFields).add($preorderFields).find('.field-error').removeClass('show');
        $deliveryFields.add($pickupFields).add($preorderFields).find('.border-color').removeClass('border-color');
    }

    function applyPreorderType() {
        $preorderDeliveryAddress.toggle($preorderType.val() === 'delivery');
        updateSummaryTotals();
    }

    $('input[name="fulfilment-method"]').on('change', function () {
        applyFulfilmentMethod();

        // Customer switched back to Delivery: re-check whatever postcode is in the box
        if (fulfilmentMethod() === 'delivery') {
            checkPostcode();
        }
    });
    $preorderType.on('change', applyPreorderType);
    applyFulfilmentMethod();
    applyPreorderType();

    /* =========================================================
        INLINE DELIVERY-AREA & DYNAMIC FEE CHECK (normal Delivery only)
        Runs when the customer types, leaves the field, pastes,
        uses browser autofill, OR when the postcode is pre-filled
        from their saved account — and again just before the order
        is placed if it hasn't been checked yet.
    ========================================================== */

    function showZipcodeResult(message, state) {
        $zipcodeResult
            .text(message)
            .removeClass('is-available is-unavailable is-checking')
            .addClass('show ' + state);
    }

    function clearZipcodeResult() {
        $zipcodeResult.removeClass('show is-available is-unavailable is-checking').text('');
    }

    function checkPostcode() {
        const postcode = $zipcode.val().trim();
        const key = normalisePostcode(postcode);

        // Empty or not a valid UK postcode yet: reset, so the button is never left disabled
        if (postcode === '' || !ukPostcodeRegex.test(postcode)) {
            checkSeq++;
            lastCheckedPostcode = null;
            pendingPostcode = null;
            pendingPromise = null;
            deliveryAvailable = true;
            currentDeliveryFee = null;
            clearZipcodeResult();
            hideAddressPicker();
            $continueBtn.prop('disabled', false);
            updateSummaryTotals();
            return Promise.resolve();
        }

        // Already answered for this postcode, or already asking about it
        if (key === lastCheckedPostcode) {
            return Promise.resolve();
        }
        if (key === pendingPostcode && pendingPromise) {
            return pendingPromise;
        }

        const seq = ++checkSeq;
        pendingPostcode = key;
        showZipcodeResult('Checking delivery availability…', 'is-checking');

        pendingPromise = fetch('{{ route('delivery-check.check') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
            body: JSON.stringify({ postcode }),
        })
        .then(res => res.json())
        .then(data => {
            if (seq !== checkSeq) return;          // a newer check replaced this one

            pendingPostcode = null;
            pendingPromise = null;
            lastCheckedPostcode = key;
            deliveryAvailable = !!data.available;

            const parsedFee = parseFloat(data.fee);
            currentDeliveryFee = (deliveryAvailable && !isNaN(parsedFee)) ? parsedFee : null;

            const message = data.message || (deliveryAvailable ? 'Delivery available' : 'Out of delivery area');
            showZipcodeResult(message, deliveryAvailable ? 'is-available' : 'is-unavailable');

            $continueBtn.prop('disabled', fulfilmentMethod() === 'delivery' && !deliveryAvailable);
            updateSummaryTotals();

            // Deliverable postcode: offer the list of addresses to pick from
            if (deliveryAvailable && fulfilmentMethod() === 'delivery') {
                loadAddresses(postcode);
            } else {
                hideAddressPicker();
            }
        })
        .catch(() => {
            if (seq !== checkSeq) return;

            pendingPostcode = null;
            pendingPromise = null;
            lastCheckedPostcode = null;
            clearZipcodeResult();
            deliveryAvailable = true;
            currentDeliveryFee = null;
            $continueBtn.prop('disabled', false);
            updateSummaryTotals();
        });

        return pendingPromise;
    }

    /* =========================================================
        ADDRESS SEARCH (Google Places)
        After a valid, deliverable postcode, the Delivery Address box
        suggests real addresses near that postcode as the customer
        types a house number or street. Picking one fills the address
        (and flat number). If Google is unavailable the box simply
        works as a normal text field.
    ========================================================== */

    const GMAPS_KEY = @json(config('services.google_maps.key'));
    const $addrInput = $('#checkout-address');
    const $addrList = $('#addr-suggest');

    let gPlaces = null;
    let gGeocoder = null;
    let gReady = null;
    let addrCenter = null;          // {lat, lng} of the entered postcode
    let addrPostcodeKey = null;
    let addrToken = null;           // one billing session per address picked
    let geoSeq = 0;
    let searchSeq = 0;
    let addrTimer = null;
    let addrItems = [];
    let addrActive = -1;
    let addrFilling = false;

    function loadGoogle() {
        if (gReady) return gReady;

        gReady = new Promise(function (resolve, reject) {
            if (window.google && google.maps && google.maps.importLibrary) { resolve(); return; }
            if (!GMAPS_KEY) { reject(new Error('No Google Maps key set')); return; }

            window.__jpGmapsReady = resolve;
            const s = document.createElement('script');
            s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(GMAPS_KEY) + '&loading=async&v=weekly&callback=__jpGmapsReady';
            s.async = true;
            s.onerror = function () { reject(new Error('Google Maps failed to load')); };
            document.head.appendChild(s);
        }).then(function () {
            return Promise.all([google.maps.importLibrary('places'), google.maps.importLibrary('geocoding')]);
        }).then(function (libs) {
            gPlaces = libs[0];
            gGeocoder = new libs[1].Geocoder();
        });

        gReady.catch(function () { gReady = null; });
        return gReady;
    }

    function closeAddrList() {
        $addrList.attr('hidden', true).empty();
        addrItems = [];
        addrActive = -1;
    }

    function hideAddressPicker() {
        geoSeq++;
        searchSeq++;
        addrCenter = null;
        addrPostcodeKey = null;
        closeAddrList();
    }

    /* Called once a postcode is confirmed deliverable: find its location so suggestions are local. */
    function loadAddresses(postcode) {
        const key = normalisePostcode(postcode);

        if (key === addrPostcodeKey && addrCenter) {
            return;
        }

        addrPostcodeKey = key;
        addrCenter = null;
        const seq = ++geoSeq;

        loadGoogle().then(function () {
            return gGeocoder.geocode({ address: postcode, componentRestrictions: { country: 'GB' } });
        }).then(function (res) {
            if (seq !== geoSeq) return;

            const loc = res.results && res.results[0] && res.results[0].geometry.location;

            if (loc) {
                addrCenter = { lat: loc.lat(), lng: loc.lng() };
                $addrInput.attr('placeholder', 'Start typing your house number or street');
            }
        }).catch(function () { /* silent: the customer just types the address */ });
    }

    function searchAddresses(q) {
        const seq = ++searchSeq;

        if (!addrToken) {
            addrToken = new gPlaces.AutocompleteSessionToken();
        }

        gPlaces.AutocompleteSuggestion.fetchAutocompleteSuggestions({
            input: q + ' ' + $zipcode.val().trim(),
            sessionToken: addrToken,
            includedRegionCodes: ['gb'],
            locationBias: { center: addrCenter, radius: 2000 }
        }).then(function (r) {
            if (seq !== searchSeq) return;

            addrItems = ((r && r.suggestions) || []).filter(function (s) { return s.placePrediction; }).slice(0, 8);

            if (!addrItems.length) { closeAddrList(); return; }

            $addrList.empty();

            addrItems.forEach(function (s, i) {
                const p = s.placePrediction;
                const main = p.mainText ? p.mainText.text : p.text.text;
                const sub = p.secondaryText ? p.secondaryText.text : '';
                const $li = $('<li role="option">').attr('data-i', i).text(main);
                if (sub) { $('<small>').text(sub).appendTo($li); }
                $addrList.append($li);
            });

            $addrList.append($('<li class="addr-powered" aria-hidden="true">').text('Powered by Google'));
            addrActive = -1;
            $addrList.removeAttr('hidden');
        }).catch(function () {
            if (seq === searchSeq) closeAddrList();
        });
    }

    function pickAddress(i) {
        const item = addrItems[i];

        if (!item) return;

        const place = item.placePrediction.toPlace();

        place.fetchFields({ fields: ['addressComponents', 'formattedAddress'] }).then(function () {
            const comps = place.addressComponents || [];
            const part = function (type) {
                const c = comps.find(function (x) { return x.types.indexOf(type) !== -1; });
                return c ? c.longText : '';
            };

            const street = [part('street_number'), part('route')].filter(Boolean).join(' ');
            let line = [part('premise'), street].filter(Boolean).join(', ');

            if (!line) {
                line = String(place.formattedAddress || '').replace(/,\s*UK$/i, '');
            }

            addrFilling = true;
            $addrInput.val(line).trigger('input');
            addrFilling = false;

            const flat = part('subpremise');
            if (flat) { $('#checkout-apartment').val(flat); }

            // If Google places the address in a different full postcode, use it so the delivery fee is right.
            const pc = part('postal_code');
            if (ukPostcodeRegex.test(pc) && normalisePostcode(pc) !== normalisePostcode($zipcode.val())) {
                $zipcode.val(pc).trigger('change');
                if (window.JpToast) { JpToast.info('Postcode updated to ' + pc + ' to match your address.', 'Postcode updated', 4500); }
            }

            addrToken = null;       // this billing session is finished
            closeAddrList();
        }).catch(function () {
            closeAddrList();
        });
    }

    $addrInput.on('input', function () {
        if (addrFilling) return;

        clearTimeout(addrTimer);
        const q = $addrInput.val().trim();

        if (q.length < 2 || !addrCenter || !gPlaces || fulfilmentMethod() !== 'delivery') {
            closeAddrList();
            return;
        }

        addrTimer = setTimeout(function () { searchAddresses(q); }, 250);
    });

    $addrInput.on('keydown', function (e) {
        const $items = $addrList.find('li[data-i]');

        if ($addrList.attr('hidden') || !$items.length) return;

        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            addrActive = (addrActive + (e.key === 'ArrowDown' ? 1 : -1) + $items.length) % $items.length;
            $items.removeClass('is-active').eq(addrActive).addClass('is-active');
        } else if (e.key === 'Enter' && addrActive > -1) {
            e.preventDefault();
            pickAddress(parseInt($items.eq(addrActive).attr('data-i'), 10));
        } else if (e.key === 'Escape') {
            closeAddrList();
        }
    });

    // mousedown (not click) so the choice lands before the input loses focus
    $addrList.on('mousedown', 'li[data-i]', function (e) {
        e.preventDefault();
        pickAddress(parseInt($(this).attr('data-i'), 10));
    });

    $addrInput.on('blur', function () { setTimeout(closeAddrList, 150); });

    // Typing, pasting and browser autofill
    let zipTimer;
    $zipcode.on('input', function () {
        clearTimeout(zipTimer);
        zipTimer = setTimeout(checkPostcode, 500);
    });
    $zipcode.on('blur change', checkPostcode);

    // Saved-account or autofilled postcode: check as soon as the page opens
    function checkPrefilledPostcode() {
        if (fulfilmentMethod() === 'delivery' && $zipcode.val().trim() !== '') {
            checkPostcode();
        }
    }
    checkPrefilledPostcode();
    $(window).on('load', checkPrefilledPostcode);
    setTimeout(checkPrefilledPostcode, 800);       // autofill can land after the page loads

    /* =========================================================
        DISCOUNT / LOYALTY CODE
    ========================================================== */

    const $couponInput = $('#coupon-code');
    const $couponBtn = $('#coupon-apply-btn');
    const $couponMsg = $('#coupon-message');

    function setCouponMessage(text, ok) {
        $couponMsg.text(text).css('color', ok ? '#1a9c5c' : '#b22b40').show();
    }

    function clearCoupon(message) {
        appliedCouponCode = null;
        couponDiscount = 0;
        $couponInput.prop('readonly', false).val('');
        $couponBtn.text('Apply');

        if (message) {
            setCouponMessage(message, false);
        } else {
            $couponMsg.hide();
        }

        updateSummaryTotals();
    }

    $couponBtn.on('click', function () {
        // Once a code is applied, this button becomes "Remove".
        if (appliedCouponCode) {
            clearCoupon();
            return;
        }

        const code = $couponInput.val().trim();
        const email = $('#checkout-email').val().trim();

        if (code === '') {
            setCouponMessage('Enter your discount code.', false);
            return;
        }

        if (email === '') {
            setCouponMessage('Enter your email above first — the code is tied to it.', false);
            return;
        }

        $couponBtn.prop('disabled', true).text('Checking…');

        fetch('{{ route('storefront.coupon.check') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
            body: JSON.stringify({ code: code, email: email }),
        })
        .then(res => res.json().then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            if (!ok || !data.valid) {
                const message = (data.errors && data.errors.email && data.errors.email[0])
                    || data.message
                    || 'That code could not be applied.';
                setCouponMessage(message, false);
                $couponBtn.text('Apply');
                return;
            }

            appliedCouponCode = data.code;
            couponDiscount = parseFloat(data.discount) || 0;
            $couponInput.val(data.code).prop('readonly', true);
            $couponBtn.text('Remove');
            setCouponMessage(data.message, true);
            updateSummaryTotals();
        })
        .catch(() => {
            setCouponMessage('Could not check the code. Please try again.', false);
            $couponBtn.text('Apply');
        })
        .finally(() => $couponBtn.prop('disabled', false));
    });

    // A code only works with the email it was sent to, so editing the
    // email after applying a code removes the code.
    $('#checkout-email').on('input', function () {
        if (appliedCouponCode) {
            clearCoupon('Email changed — please apply your code again.');
        }
    });

    /* =========================================================
        CONTINUE BUTTON SUBMIT GUARD
    ========================================================== */

    $continueBtn.on('click', function (e) {

        // Basket is below the minimum order set in Admin > Settings.
        // (The server enforces this too — this just gives instant feedback.)
        if (belowMinimum) {
            e.preventDefault();
            const note = document.querySelector('.minimum-order-note');
            if (note) {
                note.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return false;
        }

        // Delivery: make sure the postcode in the box (typed OR pre-filled) has really been checked
        if (fulfilmentMethod() === 'delivery') {
            const typed = $zipcode.val().trim();

            if (ukPostcodeRegex.test(typed) && normalisePostcode(typed) !== lastCheckedPostcode && !verifyOnce) {
                e.preventDefault();
                verifyOnce = true;
                $continueBtn.prop('disabled', true).text('Checking postcode…');

                checkPostcode().then(function () {
                    $continueBtn.prop('disabled', false).text('Continue to Payment');
                    $continueBtn.trigger('click');          // now runs with the real result
                    if (!deliveryAvailable) {
                        $continueBtn.prop('disabled', true);
                    }
                });

                return false;
            }
            verifyOnce = false;
        }

        if (fulfilmentMethod() === 'delivery' && !deliveryAvailable) {
            e.preventDefault();
            showFieldError($zipcode, $('#checkout-zipcode-error'), 'Sorry, we do not deliver to this postcode.');
            return false;
        }

        let hasError = false;
        const method = fulfilmentMethod();
        const preorder = method === 'preorder';
        const pickup = method === 'pickup';
        const preorderSubtype = preorder ? $preorderType.val() : null;

        const email = $('#checkout-email').val().trim();
        const phone = $('#checkout-phone').val().trim();
        const paymentMethod = $('input[name="payment-method"]:checked').val() || 'cod';

        const firstName = preorder
            ? $('#checkout-first-name-preorder').val().trim()
            : pickup
                ? $('#checkout-first-name-pickup').val().trim()
                : $('#checkout-first-name').val().trim();
        const lastName = preorder
            ? $('#checkout-last-name-preorder').val().trim()
            : pickup
                ? $('#checkout-last-name-pickup').val().trim()
                : $('#checkout-last-name').val().trim();

        if (email === '') {
            showFieldError($('#checkout-email'), $('#checkout-email-error'), 'Please Enter Email');
            hasError = true;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showFieldError($('#checkout-email'), $('#checkout-email-error'), 'Please Enter a Valid Email');
            hasError = true;
        }

        if (preorder) {

            if (firstName === '') {
                showFieldError($('#checkout-first-name-preorder'), $('#checkout-first-name-preorder-error'), 'Please Enter First Name');
                hasError = true;
            }
            if (lastName === '') {
                showFieldError($('#checkout-last-name-preorder'), $('#checkout-last-name-preorder-error'), 'Please Enter Last Name');
                hasError = true;
            }

            const preorderDate = $('#preorder-date').val();
            const preorderTime = $('#preorder-time').val();

            if (preorderDate === '') {
                showFieldError($('#preorder-date'), $('#preorder-date-error'), 'Please choose a date');
                hasError = true;
            }
            if (preorderTime === '') {
                showFieldError($('#preorder-time'), $('#preorder-time-error'), 'Please choose a time');
                hasError = true;
            }

            if (preorderSubtype === 'delivery') {
                const preorderAddress = $('#preorder-address').val().trim();
                const preorderZipcode = $('#preorder-zipcode').val().trim();

                if (preorderAddress === '') {
                    showFieldError($('#preorder-address'), $('#preorder-address-error'), 'Please Enter Address');
                    hasError = true;
                }
                if (preorderZipcode === '') {
                    showFieldError($('#preorder-zipcode'), $('#preorder-zipcode-error'), 'Please Enter Postcode');
                    hasError = true;
                } else if (!ukPostcodeRegex.test(preorderZipcode)) {
                    showFieldError($('#preorder-zipcode'), $('#preorder-zipcode-error'), 'Please Enter a Valid UK Postcode');
                    hasError = true;
                }
            }

        } else if (pickup) {
            if (firstName === '') {
                showFieldError($('#checkout-first-name-pickup'), $('#checkout-first-name-pickup-error'), 'Please Enter First Name');
                hasError = true;
            }
            if (lastName === '') {
                showFieldError($('#checkout-last-name-pickup'), $('#checkout-last-name-pickup-error'), 'Please Enter Last Name');
                hasError = true;
            }
        } else {
            if (firstName === '') {
                showFieldError($('#checkout-first-name'), $('#checkout-first-name-error'), 'Please Enter First Name');
                hasError = true;
            }
            if (lastName === '') {
                showFieldError($('#checkout-last-name'), $('#checkout-last-name-error'), 'Please Enter Last Name');
                hasError = true;
            }

            const address = $('#checkout-address').val().trim();
            const zipcode = $zipcode.val().trim();

            if (address === '') {
                showFieldError($('#checkout-address'), $('#checkout-address-error'), 'Please Enter Address');
                hasError = true;
            }

            if (zipcode === '') {
                showFieldError($zipcode, $('#checkout-zipcode-error'), 'Please Enter Postcode');
                hasError = true;
            } else if (!ukPostcodeRegex.test(zipcode)) {
                showFieldError($zipcode, $('#checkout-zipcode-error'), 'Please Enter a Valid UK Postcode');
                hasError = true;
            }
        }

        if (phone === '') {
            showFieldError($('#checkout-phone'), $('#checkout-phone-error'), 'Please Enter Mobile Number');
            hasError = true;
        } else if (!/^\d{11}$/.test(phone)) {
            showFieldError($('#checkout-phone'), $('#checkout-phone-error'), 'Mobile number must be 11 digits');
            hasError = true;
        } else if (!/^0\d{10}$/.test(phone)) {
            showFieldError($('#checkout-phone'), $('#checkout-phone-error'), 'Mobile number format is invalid');
            hasError = true;
        }

        if (hasError) {
            return;
        }

        const payload = {
            first_name: firstName,
            last_name: lastName,
            email: email,
            phone: phone,
            is_pre_order: preorder,
            pre_order_date: preorder ? $('#preorder-date').val() : null,
            pre_order_time: preorder ? $('#preorder-time').val() : null,
            payment_method: paymentMethod,
            coupon_code: appliedCouponCode,
        };

        if (preorder) {
            payload.order_type = preorderSubtype;

            if (preorderSubtype === 'delivery') {
                payload.address = $('#preorder-address').val().trim();
                payload.apartment = $('#preorder-apartment').val().trim() || null;
                payload.city = $('#preorder-city option:selected').text();
                payload.postcode = $('#preorder-zipcode').val().trim();
                payload.notes = null;
                payload.delivery_fee = 0;
            } else {
                payload.address = null;
                payload.apartment = null;
                payload.city = null;
                payload.postcode = null;
                payload.notes = null;
                payload.delivery_fee = 0;
            }
        } else if (pickup) {
            payload.order_type = 'pickup';
            payload.address = null;
            payload.apartment = null;
            payload.city = null;
            payload.postcode = null;
            payload.notes = null;
            payload.delivery_fee = 0;
        } else {
            payload.order_type = 'delivery';
            payload.address = $('#checkout-address').val().trim();
            payload.apartment = $('#checkout-apartment').val().trim() || null;
            payload.city = $('#checkout-city option:selected').text();
            payload.postcode = $zipcode.val().trim();
            payload.notes = $('#checkout-delivery-notes').val().trim() || null;
            payload.delivery_fee = (currentDeliveryFee !== null && !isNaN(currentDeliveryFee)) ? currentDeliveryFee : 0;
        }

        const originalLabel = $continueBtn.text();
        $continueBtn.prop('disabled', true).text('Please wait...');

        showPreloader(
            preorder
                ? (preorderSubtype === 'dining' ? 'Booking your table…' : 'Scheduling your pre-order…')
                : pickup
                    ? 'Confirming your pickup order…'
                    : 'Placing your delivery order…'
        );

        fetch('{{ route('storefront.checkout.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            body: JSON.stringify(payload)
        })
        .then(function (response) {
            if (!response.ok) {
                return response.json().then(function (err) {
                    throw new Error(err.message || 'Something went wrong placing your order.');
                });
            }
            return response.json();
        })
        .then(function (data) {
            // Card: order saved but NOT paid yet - open the card payment window.
            if (data.requires_payment) {
                hidePreloader();
                openCardPanel(data);
                return;
            }

            $preloaderText.text('Order confirmed — taking you to your receipt…');
            window.location.href = data.confirmation_url;
        })
        .catch(function (error) {
            hidePreloader();
            notifyError(error.message);
            $continueBtn.prop('disabled', false).text(originalLabel);
        });
    });

    /* =========================================================
        TOASTS (fall back to alert if the toast file is missing)
    ========================================================== */

    function notifyError(message, title) {
        if (window.JpToast) { JpToast.error(message, title || 'Something went wrong', 8000); } else { alert(message); }
    }

    function notifySuccess(message, title) {
        if (window.JpToast) { JpToast.success(message, title); }
    }

    /* =========================================================
        CARD PAYMENT MODAL (Dojo)
        1. "Continue to Payment" saves the order as awaiting_payment
        2. The payment window opens (form locked behind it)
        3. "Pay" -> Dojo takes the payment -> server asks Dojo if it
           really succeeded -> receipt page
    ========================================================== */

    const $cardPanel = $('#card-panel');
    const $cardPayBtn = $('#card-pay-btn');
    const $cardEditBtn = $('#card-edit-btn, #card-close-btn');
    const $cardErrors = $('#card-errors');
    const csrf = () => $('meta[name="csrf-token"]').attr('content');

    let dojoCard = null;
    let cardCtx = null;
    let dojoScriptPromise = null;
    let lastFocus = null;

    function loadDojoScript() {
        if (window.Dojo) return Promise.resolve();
        if (dojoScriptPromise) return dojoScriptPromise;

        // Dojo requires this file to be loaded straight from their CDN.
        dojoScriptPromise = new Promise(function (resolve, reject) {
            const s = document.createElement('script');
            s.src = 'https://cdn.dojo.tech/payments/v1/client.js';
            s.onload = resolve;
            s.onerror = function () {
                dojoScriptPromise = null;
                reject(new Error('Could not load the secure card form. Please check your connection and try again.'));
            };
            document.head.appendChild(s);
        });

        return dojoScriptPromise;
    }

    function lockForm(on) {
        $('#checkout-info-form').toggleClass('is-locked', on)
            .find('input, select, textarea').prop('disabled', on);
        $('#coupon-code, #coupon-apply-btn').prop('disabled', on);
    }

    function showCardErrors(errors) {
        $cardErrors.empty();

        if (errors && errors.length) {
            const $ul = $('<ul>');
            errors.forEach(function (e) { $('<li>').text(e.message).appendTo($ul); });
            $cardErrors.append($ul);
        }
    }

    /* The bank's 3D Secure / OTP screen is added to the page by Dojo's script,
       at the bottom of the page. Tag whatever Dojo adds so the CSS above shows
       it as a panel in the same spot as our payment window. */
    let bankObserver = null;

    function hasBankContent(el) {
        return el.tagName === 'IFRAME'
            || !!el.querySelector('iframe, form, input, button')
            || el.textContent.trim().length > 0;
    }

    function tagBankScreen(node) {
        if (node.nodeType !== 1) return;

        const tag = node.tagName;

        if (node.id === 'card-panel' || node.id === 'checkout-preloader'
            || node.classList.contains('jpt-wrap') || node.classList.contains('cm')
            || tag === 'SCRIPT' || tag === 'STYLE' || tag === 'LINK') {
            return;
        }

        node.classList.add('jp-bank-screen');
    }

    /* Show a tagged panel only while it really holds the bank's screen. */
    function syncBankScreens() {
        let any = false;

        document.querySelectorAll('.jp-bank-screen').forEach(function (el) {
            const ready = hasBankContent(el);
            el.classList.toggle('jp-bank-ready', ready);
            any = any || ready;
        });

        $cardPanel.toggleClass('is-verifying', any);
    }

    function watchForBankScreen(on) {
        if (bankObserver) { bankObserver.disconnect(); bankObserver = null; }

        if (!on) {
            $cardPanel.removeClass('is-verifying');
            return;
        }

        bankObserver = new MutationObserver(function (muts) {
            muts.forEach(function (m) {
                if (m.target === document.body) { m.addedNodes.forEach(tagBankScreen); }
            });
            syncBankScreens();
        });
        bankObserver.observe(document.body, { childList: true, subtree: true });
    }

    function openModal() {
        lastFocus = document.activeElement;
        $cardPanel.addClass('is-open').attr('aria-hidden', 'false');
        $('body').addClass('cm-lock');
        setTimeout(function () { $cardPanel.find('.cm-dialog')[0].focus(); }, 60);
    }

    function closeModal() {
        $cardPanel.removeClass('is-open is-processing').attr('aria-hidden', 'true');
        watchForBankScreen(false);
        $('body').removeClass('cm-lock');
        if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
    }

    // Escape closes the window, unless a payment is being processed
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $cardPanel.hasClass('is-open') && !$('#card-edit-btn').prop('disabled')) {
            discardUnpaidOrder();
        }
    });

    function openCardPanel(data) {
        cardCtx = data;

        loadDojoScript().then(function () {
            lockForm(true);

            $cardErrors.empty();
            $('#dojo-card').empty();
            $cardPayBtn.prop('disabled', false).text('Pay ' + data.amount_display);
            $cardEditBtn.prop('disabled', false);

            watchForBankScreen(true);

            dojoCard = new Dojo.Payment({
                paymentDetails: { paymentToken: data.client_secret },
                containerId: 'dojo-card',
                fontCss: ['https://fonts.googleapis.com/css2?family=Poppins:wght@400;500&display=swap'],
                styles: {
                    base: {
                        fontFamily: 'Poppins, system-ui, sans-serif',
                        fontSize: '15px',
                        color: '#1A1A1A',
                        backgroundColor: '#ffffff',
                        padding: '12px 14px',
                        border: '1px solid #e5e5e5',
                        borderRadius: '8px',
                        width: '100%',
                        boxSizing: 'border-box'
                    }
                }
            }, showCardErrors);

            $('#cm-amount').text(data.amount_display);
            $('#bank-amount').text(data.amount_display);
            $('#bank-order').text('Order ' + data.order_number);
            $('#cm-order').text('Order ' + data.order_number);
            openModal();

            if (window.JpToast) {
                JpToast.info('Your order is saved. Enter your card details to pay ' + data.amount_display + '.', 'Almost there', 5000);
            }
        }).catch(function (err) {
            notifyError(err.message);
            discardUnpaidOrder();
        });
    }

    /* "Edit details" / X / Escape (or a failure before the card box opened): drop the unpaid order, unlock the form. */
    function discardUnpaidOrder() {
        const cancelUrl = cardCtx && cardCtx.cancel_url;

        closeModal();
        $('#dojo-card').empty();
        showCardErrors(null);
        dojoCard = null;
        cardCtx = null;

        lockForm(false);
        $continueBtn.show().prop('disabled', false).text('Continue to Payment');
        applyFulfilmentMethod();

        if (cancelUrl) {
            fetch(cancelUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() } });
        }
    }

    function enablePay() {
        $cardPanel.removeClass('is-processing');
        $cardPayBtn.prop('disabled', false).text('Pay ' + (cardCtx ? cardCtx.amount_display : ''));
        $cardEditBtn.prop('disabled', false);
    }

    $cardEditBtn.on('click', discardUnpaidOrder);

    $cardPayBtn.on('click', function () {
        if (!dojoCard || !cardCtx) return;

        $cardPayBtn.prop('disabled', true).text('Verifying with your bank…');
        $cardEditBtn.prop('disabled', true);
        showCardErrors(null);

        // Let the bank's 3D Secure / OTP screen show on top of everything
        $cardPanel.addClass('is-processing');

        dojoCard.executePayment()
            .then(function () { confirmPayment(0); })
            .catch(function (err) {
                enablePay();
                const msg = typeof err === 'string' ? err : (err && err.message);

                if (msg) {
                    $('<div>').text(msg).appendTo($cardErrors.empty());
                }
                notifyError(msg || 'The payment was not completed. You have not been charged — please check your card details.', 'Payment not completed');
            });
    });

    /* Ask OUR server (which asks Dojo) whether the money really arrived. Never trust the browser alone. */
    function confirmPayment(attempt) {
        showPreloader('Confirming your payment…');

        fetch(cardCtx.confirm_url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify({ order_number: cardCtx.order_number })
        })
        .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, d: d }; }); })
        .then(function (r) {
            const d = r.d || {};

            if (d.status === 'paid') {
                const url = d.confirmation_url;
                cardCtx = null;                                   // stops the "leave page?" warning
                $preloaderText.text('Payment received — taking you to your receipt…');
                notifySuccess('Payment received. Thank you!', 'Paid');
                setTimeout(function () { window.location.href = url; }, 900);
                return;
            }

            if (d.status === 'pending' && attempt < 4) {
                setTimeout(function () { confirmPayment(attempt + 1); }, 2000);
                return;
            }

            hidePreloader();
            enablePay();

            if (d.status === 'unpaid') {
                notifyError(d.message || 'The payment was not completed. You have not been charged.', 'Payment not completed');
            } else {
                notifyError('We could not confirm your payment yet. If your bank shows a charge, your order will appear shortly — please do not pay again.', 'Still checking');
            }
        })
        .catch(function () {
            if (attempt < 4) {
                setTimeout(function () { confirmPayment(attempt + 1); }, 2000);
                return;
            }
            hidePreloader();
            enablePay();
            notifyError('We could not reach the server to confirm your payment. If your bank shows a charge, your order will appear shortly — please do not pay again.', 'Still checking');
        });
    }

    // Don't let a customer close the tab by accident while a card order is open.
    window.addEventListener('beforeunload', function (e) {
        if (cardCtx) { e.preventDefault(); e.returnValue = ''; }
    });

})(jQuery);
</script>
</body>
</html>