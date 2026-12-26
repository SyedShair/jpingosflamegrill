<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyCoupon;
use App\Services\GiftPoints\GiftRules;
use App\Services\GiftPoints\PointsService;
use Illuminate\Http\Request;

class GiftPointsController extends Controller
{
    public function show(PointsService $points)
    {
        $customer = auth('customer')->user();

        // Catch up on any orders that completed since the last scheduled run.
        $points->sync((int) $customer->id);

        $tiers   = $points->tiers();
        $balance = $points->balance((int) $customer->id);
        $next    = collect($tiers)->keys()->first(fn ($p) => $p > $balance);

        return view('storefront.account.gift-points', [
            'categories' => MenuController::navCategories(),
            'customer'   => $customer,
            'balance'    => $balance,
            'lifetime'   => $points->lifetime((int) $customer->id),
            'tiers'      => $tiers,
            'nextAt'     => $next,
            'perPound'   => GiftRules::perPound(),
            'expiresIn'  => GiftRules::expiresInDays(),
            'history'    => \App\Models\CustomerPoint::where('customer_id', $customer->id)->orderByDesc('id')->limit(30)->get(),
            'vouchers'   => LoyaltyCoupon::where('email', strtolower($customer->email))->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function redeem(Request $request, PointsService $points)
    {
        $data = $request->validate(['points' => ['required', 'integer']]);

        $result = $points->redeem(auth('customer')->user(), (int) $data['points']);

        return back()->with($result['ok'] ? 'gp_ok' : 'gp_error', $result['message']);
    }
}
