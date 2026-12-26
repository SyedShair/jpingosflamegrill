<?php

namespace App\Services\Customers;

use Illuminate\Support\Carbon;

/** One place that decides whether a customer is VIP / Regular / New, so the list and the profile always agree. */
class CustomerSegments
{
    public static function regularMin(): int { return max(2, (int) config('customers.regular_min_orders', 3)); }
    public static function vipOrders(): int  { return max(2, (int) config('customers.vip_min_orders', 10)); }
    public static function vipSpent(): float { return max(1.0, (float) config('customers.vip_min_spent', 300)); }
    public static function lapsedDays(): int { return max(1, (int) config('customers.lapsed_days', 60)); }

    /** @return array{0:string,1:string} label, bootstrap colour */
    public static function tag(int $completed, float $spent): array
    {
        if ($completed >= self::vipOrders() || $spent >= self::vipSpent()) { return ['VIP', 'warning']; }
        if ($completed >= self::regularMin()) { return ['Regular', 'success']; }
        if ($completed >= 1)                  { return ['New', 'info']; }

        return ['No orders yet', 'secondary'];
    }

    public static function lapsed(int $completed, $lastOrderAt): bool
    {
        if ($completed < 1 || ! $lastOrderAt) {
            return false;
        }

        return Carbon::parse($lastOrderAt)->lt(now()->subDays(self::lapsedDays()));
    }

    /** bootstrap colour for an order status */
    public static function statusColour(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'completed'                           => 'success',
            'pending'                             => 'warning',
            'confirmed', 'ready'                  => 'primary',
            'preparing'                           => 'info',
            'cancelled', 'canceled', 'rejected'   => 'danger',
            default                               => 'secondary',
        };
    }
}
