<?php

/*
 | Points -> gift vouchers.
 |
 | A logged-in customer earns points on every COMPLETED order (food subtotal after any discount, delivery fee
 | not counted). Points are swapped for a gift voucher, which is a normal coupon code that works in the
 | existing "Discount code" box at checkout. Change the numbers here (or in .env) any time; points a customer
 | already has are never lost when you change them.
 */
return [
    // points earned for every £1 spent (rounded down per order)
    'points_per_pound' => (float) env('GIFTPOINTS_PER_POUND', 1),

    // points needed => voucher value in £.  100 points = £5 is 5% back.
    'tiers' => [
        100 => 5,
        200 => 10,
        500 => 25,
    ],

    // days a voucher stays valid after it is created
    'expires_in_days' => (int) env('GIFTPOINTS_EXPIRES_DAYS', 90),

    // Only orders placed on/after this date earn points, e.g. GIFTPOINTS_START=2026-12-18.
    // Leave empty and every completed order the customer ever made counts.
    'counting_starts_at' => env('GIFTPOINTS_START') ?: null,
];
