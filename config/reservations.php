<?php

return [
    'restaurant_name'  => env('RESERVATION_RESTAURANT_NAME', 'Jpingos Flame Grill'),
    'phone'            => env('RESERVATION_PHONE', '0115 933 8412'),
    'reference_prefix' => 'JF',

    // Where the restaurant's opening hours JSON lives (existing settings table).
    'settings_table'   => 'settings',
    'settings_name'    => 'opening_hours',


    // GuestPlan (https://docs.guestplan.com). Keep the real values in .env only, never in code.
    'guestplan' => [
        'base_url'        => env('GUESTPLAN_BASE_URL'),
        'access_key'      => env('GUESTPLAN_ACCESS_KEY'),
        'restaurant_id'   => env('GUESTPLAN_RESTAURANT_ID'),
        'timeout'         => 10,

        // Path used to create a reservation. {restaurant} is replaced with GUESTPLAN_RESTAURANT_ID.
        // VERIFY against the Booking API > Reservations section of docs.guestplan.com.
        'reservations_path' => '/restaurants/{restaurant}/reservations',
    ],
];
