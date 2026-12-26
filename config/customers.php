<?php

/*
 | How the admin Customers page labels customers. Based on COMPLETED orders.
 | Change the numbers any time, then run: php artisan config:clear
 */
return [
    // 3 or more completed orders = "Regular"
    'regular_min_orders' => (int) env('CUSTOMERS_REGULAR_MIN_ORDERS', 3),

    // "VIP": this many completed orders OR this much spent (£) - whichever comes first
    'vip_min_orders' => (int) env('CUSTOMERS_VIP_MIN_ORDERS', 10),
    'vip_min_spent'  => (float) env('CUSTOMERS_VIP_MIN_SPENT', 300),

    // no order for this many days (after having ordered) = "Lapsed"
    'lapsed_days' => (int) env('CUSTOMERS_LAPSED_DAYS', 60),
];
