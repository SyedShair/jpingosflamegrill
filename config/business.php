<?php

/*
|--------------------------------------------------------------------------
| Business / legal details
|--------------------------------------------------------------------------
| Shown on the Contact page (and anywhere you include
| storefront.partials.legal-details). Payment providers such as Dojo check
| that the legal entity name on the website matches the one on the
| application, so keep these exactly as they appear on Companies House.
|
| Change them in .env, then run: php artisan config:clear
| Anything left empty is simply not shown - nothing is invented.
*/

return [
    // Registered company name, exactly as on Companies House / your Dojo application.
    'legal_name'        => env('BUSINESS_LEGAL_NAME', "Jpingo's Flame Grill Limited"),

    // The name customers know you by.
    'trading_name'      => env('BUSINESS_TRADING_NAME', "Jpingo's Flame Grill"),

    // e.g. 12345678
    'company_number'    => env('BUSINESS_COMPANY_NUMBER', '13484768'),

    // e.g. England and Wales
    'registered_in'     => env('BUSINESS_REGISTERED_IN', 'England and Wales'),

    // Full registered office address (one line). If empty, the shop address from Settings is used.
    'registered_office' => env('BUSINESS_REGISTERED_OFFICE', '18 Eton Grove, Nottingham, England, NG8 1FT'),

    // Date shown at the top of the Terms, Privacy and Refund pages. Change it when you edit the wording.
    'policies_updated'  => env('BUSINESS_POLICIES_UPDATED', '14 December 2026'),

    // Optional, only if you are VAT registered, e.g. GB123456789
    'vat_number'        => env('BUSINESS_VAT_NUMBER'),
];
