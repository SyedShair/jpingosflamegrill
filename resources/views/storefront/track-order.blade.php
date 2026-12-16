@extends('storefront.layouts.app')

@section('title', 'Track Your Order | ' . config('app.name', 'Restaurant'))

@push('styles')
<style>
    .track-order-page {
        --tp-surface: #283033;
        --tp-field: #1C2224;
        --tp-border: #3A4549;
        --tp-red: #D22027;
        --tp-red-dark: #A9181E;
        --tp-red-text: #EF4B52;
        --tp-cream: #F6EFE4;
        --tp-muted: #9BA7AB;
        color: var(--tp-cream);
    }

    .track-order-page h1, .track-order-page h2, .track-order-page h3,
    .track-order-page h4, .track-order-page h5 { color: var(--tp-cream); }
    .track-order-page .text-muted { color: var(--tp-muted) !important; }
    .track-order-page strong { color: #fff; }

    .track-order-card {
        background: var(--tp-surface);
        border: 1px solid var(--tp-border);
        border-radius: 14px;
        padding: 40px 36px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, .35);
    }

    .track-order-card .track-icon {
        width: 56px;
        height: 56px;
        margin: 0 auto 16px;
        border-radius: 50%;
        background: rgba(210, 32, 39, .15);
        color: var(--tp-red-text);
        box-shadow: 0 0 0 6px rgba(210, 32, 39, .10);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .track-order-card .single-input-item input {
        background: var(--tp-field);
        color: var(--tp-cream);
        border: 1px solid var(--tp-border);
        border-radius: 8px;
        padding: 12px 16px;
        width: 100%;
        font-size: 14px;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .track-order-card .single-input-item input::placeholder { color: var(--tp-muted); opacity: 1; }

    .track-order-card .single-input-item input:focus {
        outline: none;
        border-color: var(--tp-red);
        box-shadow: 0 0 0 3px rgba(210, 32, 39, .22);
    }

    .track-order-card button[type="submit"] {
        background: var(--tp-red) !important;
        border: 1px solid var(--tp-red) !important;
        color: #fff !important;
        border-radius: 8px !important;
        padding: 14px;
        font-weight: 700;
        letter-spacing: .02em;
        text-transform: uppercase;
        font-size: 13px;
        transition: background .2s ease, transform .15s ease;
    }

    .track-order-card button[type="submit"]:hover:not(:disabled) {
        background: var(--tp-red-dark) !important;
        border-color: var(--tp-red-dark) !important;
        transform: translateY(-1px);
    }

    .track-order-card button[type="submit"]:disabled { opacity: .7; }

    #track-order-error {
        background: rgba(210, 32, 39, .14);
        border: 1px solid rgba(210, 32, 39, .55);
        border-left: 4px solid var(--tp-red);
        color: #FFC2C5;
        border-radius: 8px;
        font-size: 14px;
    }

    /* The result block is loaded by AJAX; give its tables and links the same dark look. */
    #track-order-result-wrapper { color: var(--tp-cream); }
    #track-order-result-wrapper a { color: var(--tp-red-text); }
    #track-order-result-wrapper .table {
        --bs-table-bg: var(--tp-surface); --bs-table-color: var(--tp-cream);
        --bs-table-border-color: var(--tp-border);
        color: var(--tp-cream);
    }
    #track-order-result-wrapper .table > :not(caption) > * > * {
        background: var(--tp-surface); color: var(--tp-cream); border-color: var(--tp-border);
    }

    @media (max-width: 575px) {
        .track-order-card { padding: 28px 20px; }
    }
</style>
@endpush

@section('content')

    

    <div class="section section-margin track-order-page">
        <div class="container">

            <div class="row">
                <div class="col-lg-6 mx-auto" id="track-order-form-wrapper">

                    <div class="track-order-card">

                        <div class="text-center mb-4">
                            <div class="track-icon">
                                <i class="fa fa-search"></i>
                            </div>
                            <h4 class="mb-2">Where's my order?</h4>
                            <p class="desc-content text-muted mb-0">
                                Enter your order number and the email you used at checkout to view its status.
                            </p>
                        </div>

                        <div class="alert alert-danger d-none" id="track-order-error"></div>

                        <form method="POST" action="{{ route('storefront.track-order.lookup') }}" id="track-order-form">
                            @csrf

                            <div class="single-input-item mb-3">
                                <input type="text" name="order_number" placeholder="Order Number (e.g. ORD-XXXXXXXX)">
                            </div>

                            <div class="single-input-item mb-3">
                                <input type="email" name="email" placeholder="Email">
                            </div>

                            <div class="single-input-item">
                                <button type="submit" class="btn btn-dark btn-hover-primary w-100" id="track-order-submit">
                                    Track Order
                                </button>
                            </div>

                        </form>

                    </div>

                </div>

                <div class="col-12 d-none" id="track-order-result-wrapper"></div>

            </div>

        </div>
    </div>

@endsection

@push('scripts')
<script>
(function ($) {
    "use strict";

    const $formWrapper = $('#track-order-form-wrapper');
    const $resultWrapper = $('#track-order-result-wrapper');
    const $errorBox = $('#track-order-error');
    const $form = $('#track-order-form');
    const $submitBtn = $('#track-order-submit');

    function showForm() {
        $resultWrapper.addClass('d-none').empty();
        $formWrapper.removeClass('d-none');
    }

    function showResult(html) {
        $formWrapper.addClass('d-none');
        $resultWrapper.html(html).removeClass('d-none');
    }

    $form.on('submit', function (e) {
        e.preventDefault();

        $errorBox.addClass('d-none').text('');

        const original = $submitBtn.html();
        $submitBtn.prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Looking up...'
        );

        fetch($form.attr('action'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            body: JSON.stringify({
                order_number: $form.find('[name="order_number"]').val(),
                email: $form.find('[name="email"]').val()
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showResult(data.html);
            } else {
                $errorBox.removeClass('d-none').text(data.message || 'We couldn\'t find that order.');
            }
        })
        .catch(() => {
            $errorBox.removeClass('d-none').text('Something went wrong. Please try again.');
        })
        .finally(() => {
            $submitBtn.prop('disabled', false).html(original);
        });
    });

    // The "Track a different order" link lives inside the AJAX-injected
    // result partial, so this has to be a delegated handler rather than
    // a direct one bound at page load.
    $(document).on('click', '#track-another-order', function (e) {
        e.preventDefault();
        $form[0].reset();
        showForm();
    });

})(jQuery);
</script>
@endpush