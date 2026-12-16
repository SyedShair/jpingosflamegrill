<?php

// Save as: app/Support/OrderItemGrouper.php   (create the "Support" folder if it doesn't exist)

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Order;

/**
 * Groups an order's items by their menu category (STARTERS, MAINS, ...)
 * for the admin screens. Items with no category (deals / bundles) go under
 * "Deals", anything else under "Other".
 *
 * Usage in Blade:
 *   @foreach (\App\Support\OrderItemGrouper::group($order) as $category => $items) ... @endforeach
 */
class OrderItemGrouper
{
    /** menu_item_id => category name (or null), cached for the request */
    private static array $cache = [];

    /**
     * @return array<string, array<int, \App\Models\OrderItem>>  category name => items
     *                                                            (in the order the items were placed)
     */
    public static function group(Order $order): array
    {
        $items = $order->items;

        $ids   = $items->pluck('menu_item_id')->filter()->unique()->values()->all();
        $names = self::categoryNames($ids);

        $groups = [];
        foreach ($items as $item) {
            $name = $names[$item->menu_item_id] ?? null;
            $key  = $name ?: (($item->deal_name || $item->deal_id) ? 'Deals' : 'Other');

            $groups[$key][] = $item;
        }

        return $groups;
    }

    /** @param int[] $ids */
    private static function categoryNames(array $ids): array
    {
        $missing = array_values(array_diff($ids, array_keys(self::$cache)));

        if ($missing && class_exists(MenuItem::class)) {
            try {
                $found = MenuItem::with('category')
                    ->whereIn('id', $missing)
                    ->get()
                    ->mapWithKeys(fn ($m) => [$m->id => $m->category->name ?? null])
                    ->all();
            } catch (\Throwable $e) {
                report($e);
                $found = [];
            }

            foreach ($missing as $id) {
                self::$cache[$id] = $found[$id] ?? null;
            }
        }

        return array_intersect_key(self::$cache, array_flip($ids));
    }
}