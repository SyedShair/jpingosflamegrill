<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Setting;

/**
 * Terms & conditions, privacy policy and refund / cancellation policy.
 * The wording lives in resources/views/storefront/legal/*.blade.php.
 */
class LegalPageController extends Controller
{
    private const PAGES = [
        'terms'   => 'Terms and conditions',
        'privacy' => 'Privacy policy',
        'refund'  => 'Refund policy',
    ];

    public function show(string $page)
    {
       // abort_unless(array_key_exists($page, self::PAGES), 404);

        $settings = Setting::current();

        // The storefront layout (header menu / footer) needs the category tree,
        // the same one CartController passes to its pages.
        $categories = Category::topLevel()
            ->active()
            ->ordered()
            ->with(['children' => fn ($q) => $q->active()->ordered()])
            ->get();

        return view('storefront.legal.show', [
            'categories'  => $categories,
            'page'        => $page,
            'pageTitle'   => self::PAGES[$page],
            'updated'     => config('business.policies_updated', '14 December 2026'),
            'legalName'   => config('business.legal_name', "Jpingo's Flame Grill Limited"),
            'tradingName' => config('business.trading_name', "Jpingo's Flame Grill"),
            'coNumber'    => config('business.company_number', '13484768'),
            'regIn'       => config('business.registered_in', 'England and Wales'),
            'regOffice'   => config('business.registered_office', '18 Eton Grove, Nottingham, England, NG8 1FT'),
            'email'       => $settings->email ?? null,
            'phone'       => $settings->phone ?? null,
            'address'     => $settings->address ?? null,
        ]);
    }
}