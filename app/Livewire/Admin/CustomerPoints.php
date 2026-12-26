<?php

namespace App\Livewire\Admin;

use App\Models\LoyaltyCoupon;
use App\Services\GiftPoints\PointsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin > Customer Points
 * Every customer with their points (earned / spent / balance) and the gift vouchers
 * they swapped points for, including whether each voucher is unused, used, expired or cancelled.
 * Read-only: nothing here changes any data.
 */
#[Layout('layouts.app')]
class CustomerPoints extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $filter = 'all';        // all | with_points | unused | used

    public ?int $openId = null;           // customer whose details are expanded

    public function mount(PointsService $points): void
    {
        // Make sure orders completed since the last scheduled run are counted before we show numbers.
        try {
            $points->sync();
        } catch (\Throwable $e) {
            Log::warning('Customer points sync failed on admin page', ['error' => $e->getMessage()]);
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilter(): void { $this->resetPage(); }

    public function toggle(int $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
    }

    /** @return array{0:string,1:string} label, bootstrap colour */
    public function statusOf($voucher): array
    {
        if ($voucher->used_at)   { return ['Used', 'secondary']; }
        if ($voucher->voided_at) { return ['Cancelled', 'danger']; }
        if ($voucher->expires_at && $voucher->expires_at->isPast()) { return ['Expired', 'warning']; }

        return ['Unused', 'success'];
    }

    public function render()
    {
        $now          = now();
        $couponTable  = (new LoyaltyCoupon)->getTable();
        $unusedSql    = 'lc.used_at IS NULL AND lc.voided_at IS NULL AND (lc.expires_at IS NULL OR lc.expires_at > ?)';

        // points per customer
        $pts = DB::table('customer_points')
            ->selectRaw('customer_id, SUM(points) AS balance,
                         SUM(CASE WHEN points > 0 THEN points ELSE 0 END) AS earned,
                         SUM(CASE WHEN points < 0 THEN -points ELSE 0 END) AS spent')
            ->groupBy('customer_id');

        // gift vouchers per customer (the vouchers they bought with points)
        $vch = DB::table('customer_points as cp')
            ->join("{$couponTable} as lc", 'lc.id', '=', 'cp.coupon_id')
            ->where('cp.type', 'redeemed')
            ->selectRaw("cp.customer_id, COUNT(*) AS v_issued,
                         SUM(CASE WHEN lc.used_at IS NOT NULL THEN 1 ELSE 0 END) AS v_used,
                         SUM(CASE WHEN {$unusedSql} THEN 1 ELSE 0 END) AS v_unused", [$now])
            ->groupBy('cp.customer_id');

        $q = DB::table('customers as c')
            ->leftJoinSub($pts, 'p', 'p.customer_id', '=', 'c.id')
            ->leftJoinSub($vch, 'v', 'v.customer_id', '=', 'c.id')
            ->select('c.id', 'c.first_name', 'c.last_name', 'c.email', 'c.phone')
            ->selectRaw('COALESCE(p.balance, 0) AS balance, COALESCE(p.earned, 0) AS earned, COALESCE(p.spent, 0) AS spent,
                         COALESCE(v.v_issued, 0) AS v_issued, COALESCE(v.v_used, 0) AS v_used, COALESCE(v.v_unused, 0) AS v_unused');

        if (trim($this->search) !== '') {
            $s = '%' . trim($this->search) . '%';
            $q->where(function ($w) use ($s) {
                $w->where('c.first_name', 'like', $s)
                  ->orWhere('c.last_name', 'like', $s)
                  ->orWhere('c.email', 'like', $s)
                  ->orWhere('c.phone', 'like', $s)
                  ->orWhereRaw("CONCAT(c.first_name, ' ', c.last_name) LIKE ?", [$s]);
            });
        }

        match ($this->filter) {
            'with_points' => $q->whereRaw('COALESCE(p.balance, 0) > 0'),
            'unused'      => $q->whereRaw('COALESCE(v.v_unused, 0) > 0'),
            'used'        => $q->whereRaw('COALESCE(v.v_used, 0) > 0'),
            default       => null,
        };

        $customers = $q->orderByRaw('COALESCE(p.balance, 0) DESC')->orderByDesc('c.id')->paginate(15);

        // totals across every customer
        $v = DB::table('customer_points as cp')
            ->join("{$couponTable} as lc", 'lc.id', '=', 'cp.coupon_id')
            ->where('cp.type', 'redeemed')
            ->selectRaw("COUNT(*) AS issued,
                         COALESCE(SUM(CASE WHEN lc.used_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS used,
                         COALESCE(SUM(CASE WHEN {$unusedSql} THEN 1 ELSE 0 END), 0) AS unused,
                         COALESCE(SUM(CASE WHEN {$unusedSql} THEN lc.discount_value ELSE 0 END), 0) AS unused_value", [$now, $now])
            ->first();

        $totals = [
            'customers'    => (int) DB::table('customer_points')->distinct()->count('customer_id'),
            'outstanding'  => (int) DB::table('customer_points')->sum('points'),
            'issued'       => (int) ($v->issued ?? 0),
            'used'         => (int) ($v->used ?? 0),
            'unused'       => (int) ($v->unused ?? 0),
            'unused_value' => (float) ($v->unused_value ?? 0),
        ];

        // details of the expanded customer
        $history  = collect();
        $vouchers = collect();
        if ($this->openId) {
            $history  = DB::table('customer_points')->where('customer_id', $this->openId)->orderByDesc('id')->limit(50)->get();
            $ids      = $history->pluck('coupon_id')->filter()->unique()->values();
            $vouchers = $ids->isEmpty() ? collect() : LoyaltyCoupon::whereIn('id', $ids)->orderByDesc('id')->get()->keyBy('id');
        }

        return view('livewire.admin.customer-points', compact('customers', 'totals', 'history', 'vouchers'));
    }
}
