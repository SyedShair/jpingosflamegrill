<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Small JSON feed for the "choose your options" pop-up on menu cards.
 * Read-only: adding to the basket still goes through POST /cart/add.
 */
class DishOptionsController extends Controller
{
    public function show(Request $request, MenuItem $menuItem): JsonResponse
    {
        abort_unless($menuItem->is_available, 404);

        $menuItem->loadMissing(['optionGroups.values', 'primaryImage']);

        // Same base-price rule as the dish page.
        $deal = $request->filled('deal') ? Deal::find((int) $request->query('deal')) : null;
        $regular = (float) $menuItem->price;

        if ($deal) {
            $price = (float) $deal->discountedPriceFor($regular);
            $old = $price < $regular ? $regular : null;
        } elseif ($menuItem->is_on_sale) {
            $price = (float) $menuItem->discount_price;
            $old = $regular;
        } else {
            $price = $regular;
            $old = null;
        }

        $groups = $menuItem->optionGroups->map(function ($group) {
            $required = (int) $group->min_select > 0;
            $multiple = $group->selection_type === 'multiple';
            $max = null; // no cap on ticks in the pop-up: customers can choose as many as they like

            return [
                'id'       => $group->id,
                'name'     => $group->name,
                'multiple' => $multiple,
                'required' => $required,
                'min'      => (int) $group->min_select,
                'max'      => $max,
                'values'   => $group->values->map(fn ($v) => [
                    'id'    => $v->id,
                    'name'  => $v->name,
                    'delta' => round((float) $v->price_delta, 2),
                ])->values(),
            ];
        })->filter(fn ($g) => count($g['values']) > 0)->values();

        return response()->json([
            'id'     => $menuItem->id,
            'name'   => $menuItem->name,
            'url'    => route('storefront.dish', $menuItem->slug),
            'price'  => round($price, 2),
            'old'    => $old !== null ? round($old, 2) : null,
            'deal'   => $deal?->id,
            'image'  => $menuItem->primaryImage?->url,
            'groups' => $groups,
        ]);
    }
}
