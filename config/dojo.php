<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dojo payments
    |--------------------------------------------------------------------------
    | sk_sandbox_... for testing, sk_prod_... for live. The secret key lives
    | ONLY on the server (.env) - never in Blade or JavaScript.
    */

    'secret_key' => env('DOJO_SECRET_KEY'),

    'base_url' => rtrim(env('DOJO_BASE_URL', 'https://api.dojo.tech'), '/'),

    // Value of the "version" header. Dojo's docs show 2024-02-05 and 2026-02-27;
    // use the one your Dojo account is set up for.
    'version' => env('DOJO_VERSION', '2024-02-05'),

    'currency' => env('DOJO_CURRENCY', 'GBP'),

    // Webhook signing secret(s), comma separated (lets you rotate without downtime).
    'webhook_secrets' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DOJO_WEBHOOK_SECRETS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Status vocabulary - match these to YOUR existing values
    |--------------------------------------------------------------------------
    | orders.status: a card order waits as "awaiting_payment" so the kitchen
    | screen (which lists 'pending') never shows an unpaid order.
    | payments.status: 'pending' is what your COD code already uses. Set the
    | others to whatever your admin "mark as paid" already writes.
    */
    'order_status_awaiting' => 'awaiting_payment',
    'order_status_paid'     => 'pending',
    'order_status_cancelled' => 'cancelled',

    'payment_status_pending'   => 'pending',
    'payment_status_paid'      => 'paid',
    'payment_status_failed'    => 'failed',
    'payment_status_cancelled' => 'cancelled',
    'payment_status_refunded'  => 'refunded',

    // Unpaid card orders older than this are cancelled by dojo:reconcile.
    'abandon_after_minutes' => 30,
];
