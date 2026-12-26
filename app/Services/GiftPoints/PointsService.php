<?php

namespace App\Services\GiftPoints;

use App\Models\LoyaltyCoupon;
use App\Models\CustomerPoint;
use App\Services\LoyaltyService;
use App\Services\GiftPoints\GiftRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PointsService
{
    public function __construct(protected LoyaltyService $loyalty) {}

    /* ------------------------------------------------------------------ earning */

    /**
     * Gives points for every completed order that has not paid out yet.
     * Safe to run any number of times: each order can only ever be recorded once.
     * With a customer id it only looks at that customer; without one it works through everyone, in batches.
     */
    public function sync(?int $customerId = null): int
    {
        $recorded = 0;

        for ($round = 0; $round < 20; $round++) {
            $orders = DB::table('orders as o')
                ->leftJoin('customer_points as p', function ($join) {
                    $join->on('p.order_id', '=', 'o.id')->where('p.type', '=', 'earned');
                })
                ->whereNull('p.id')
                ->whereNotNull('o.customer_id')
                ->where('o.status', 'completed')
                ->when($customerId, fn ($q) => $q->where('o.customer_id', $customerId))
                ->when(GiftRules::countingStartsAt(), fn ($q, $d) => $q->where('o.created_at', '>=', $d))
                ->orderBy('o.id')
                ->limit(500)
                ->get(['o.id', 'o.customer_id', 'o.order_number', 'o.subtotal', 'o.discount_total']);

            if ($orders->isEmpty()) {
                break;
            }

            $now  = now();
            $rows = [];
            foreach ($orders as $o) {
                $rows[] = [
                    'customer_id' => $o->customer_id,
                    'order_id'    => $o->id,
                    'type'        => 'earned',
                    'points'      => $this->pointsFor((float) $o->subtotal, (float) $o->discount_total),
                    'note'        => 'Order ' . $o->order_number,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }

            // insertOrIgnore + the unique order_id: if two requests race, one of them simply inserts nothing.
            $recorded += DB::table('customer_points')->insertOrIgnore($rows);

            if ($orders->count() < 500) {
                break;
            }
        }

        return $recorded;
    }

    public function pointsFor(float $subtotal, float $discount): int
    {
        $food = max(0.0, $subtotal - $discount);

        return (int) floor($food * GiftRules::perPound());
    }

    public function balance(int $customerId): int
    {
        return (int) DB::table('customer_points')->where('customer_id', $customerId)->sum('points');
    }

    public function lifetime(int $customerId): int
    {
        return (int) DB::table('customer_points')->where('customer_id', $customerId)->where('points', '>', 0)->sum('points');
    }

    /** @return array<int,float>  points => £ value, cheapest first */
    public function tiers(): array
    {
        return GiftRules::tiers();
    }

    /* ---------------------------------------------------------------- redeeming */

    /**
     * Swaps points for a gift voucher. The voucher is a normal coupon that only works with the
     * customer's own email address, in the existing checkout "Discount code" box.
     *
     * @return array{ok: bool, message: string, coupon?: LoyaltyCoupon}
     */
    public function redeem($customer, int $points): array
    {
        $tiers = $this->tiers();

        if (! isset($tiers[$points])) {
            return ['ok' => false, 'message' => 'That voucher is not available.'];
        }

        $value = (float) $tiers[$points];
        $email = strtolower(trim((string) $customer->email));

        if ($email === '') {
            return ['ok' => false, 'message' => 'Your account has no email address, so we cannot send a voucher.'];
        }

        $this->sync((int) $customer->id);

        try {
            $coupon = DB::transaction(function () use ($customer, $points, $value, $email) {
                // Locks this customer's rows so a double click, or two tabs, can't spend the same points twice.
                $balance = (int) DB::table('customer_points')
                    ->where('customer_id', $customer->id)
                    ->lockForUpdate()
                    ->sum('points');

                if ($balance < $points) {
                    return null;
                }

                $coupon = LoyaltyCoupon::create([
                    'code'           => $this->loyalty->generateCode(),
                    'email'          => $email,
                    'discount_type'  => 'fixed',
                    'discount_value' => $value,
                    'expires_at'     => now()->addDays(GiftRules::expiresInDays()),
                ]);

                CustomerPoint::create([
                    'customer_id' => $customer->id,
                    'type'        => 'redeemed',
                    'points'      => -$points,
                    'coupon_id'   => $coupon->id,
                    'note'        => 'Gift voucher £' . number_format($value, 2) . ' (' . $coupon->code . ')',
                ]);

                return $coupon;
            });
        } catch (\Throwable $e) {
            Log::error('Gift voucher redeem failed', ['customer' => $customer->id, 'error' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'Something went wrong. Your points have not been used. Please try again.'];
        }

        if (! $coupon) {
            return ['ok' => false, 'message' => 'You do not have enough points for that voucher yet.'];
        }

        // Outside the transaction: a mail problem must never undo the voucher. It never throws.
        $this->loyalty->sendEmail($coupon);

        return [
            'ok'      => true,
            'coupon'  => $coupon,
            'message' => 'Your £' . number_format($value, 2) . ' gift voucher is ready: ' . $coupon->code
                . '. Enter it in the Discount code box at checkout (we have also emailed it to you).',
        ];
    }
}
