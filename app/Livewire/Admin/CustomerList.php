<?php

namespace App\Livewire\Admin;

use App\Services\Customers\CustomerSegments;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin > Customers: every customer with orders, spend and a VIP / Regular / New label. */
#[Layout('layouts.app')]
class CustomerList extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $segment = 'all';   // all | vip | regular | new | no_orders | lapsed

    #[Url]
    public string $sort = 'spent';    // spent | orders | recent | joined | name

    public function updatingSearch(): void  { $this->resetPage(); }
    public function updatingSegment(): void { $this->resetPage(); }
    public function updatingSort(): void    { $this->resetPage(); }

    public function tagOf($c): array
    {
        return CustomerSegments::tag((int) $c->completed_count, (float) $c->spent);
    }

    public function isLapsed($c): bool
    {
        return CustomerSegments::lapsed((int) $c->completed_count, $c->last_order_at);
    }

    public function render()
    {
        $regular = CustomerSegments::regularMin();
        $vipO    = CustomerSegments::vipOrders();
        $vipS    = CustomerSegments::vipSpent();
        $cutoff  = now()->subDays(CustomerSegments::lapsedDays())->toDateTimeString();

        $vipSql  = '(COALESCE(a.completed_count, 0) >= ? OR COALESCE(a.spent, 0) >= ?)';

        // one row per customer: all their orders boiled down
        $agg = DB::table('orders')
            ->whereNotNull('customer_id')
            ->selectRaw("customer_id,
                         COUNT(*) AS orders_count,
                         SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                         SUM(CASE WHEN status = 'completed' THEN total ELSE 0 END) AS spent,
                         MAX(created_at) AS last_order_at")
            ->groupBy('customer_id');

        $q = DB::table('customers as c')
            ->leftJoinSub($agg, 'a', 'a.customer_id', '=', 'c.id')
            ->select('c.id', 'c.first_name', 'c.last_name', 'c.email', 'c.phone', 'c.created_at', 'c.email_verified_at')
            ->selectRaw('COALESCE(a.orders_count, 0) AS orders_count, COALESCE(a.completed_count, 0) AS completed_count,
                         COALESCE(a.spent, 0) AS spent, a.last_order_at AS last_order_at');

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

        match ($this->segment) {
            'vip'       => $q->whereRaw($vipSql, [$vipO, $vipS]),
            'regular'   => $q->whereRaw("NOT {$vipSql} AND COALESCE(a.completed_count, 0) >= ?", [$vipO, $vipS, $regular]),
            'new'       => $q->whereRaw("NOT {$vipSql} AND COALESCE(a.completed_count, 0) BETWEEN 1 AND ?", [$vipO, $vipS, $regular - 1]),
            'no_orders' => $q->whereRaw('COALESCE(a.orders_count, 0) = 0'),
            'lapsed'    => $q->whereRaw('COALESCE(a.completed_count, 0) >= 1 AND a.last_order_at < ?', [$cutoff]),
            default     => null,
        };

        match ($this->sort) {
            'orders' => $q->orderByRaw('COALESCE(a.completed_count, 0) DESC'),
            'recent' => $q->orderByRaw('a.last_order_at IS NULL')->orderByDesc('a.last_order_at'),
            'joined' => $q->orderByDesc('c.id'),
            'name'   => $q->orderBy('c.first_name')->orderBy('c.last_name'),
            default  => $q->orderByRaw('COALESCE(a.spent, 0) DESC'),
        };

        $customers = $q->orderByDesc('c.id')->paginate(15);

        // totals across all customers
        $t = DB::table('customers as c')
            ->leftJoinSub($agg, 'a', 'a.customer_id', '=', 'c.id')
            ->selectRaw("COUNT(*) AS total,
                         COALESCE(SUM(CASE WHEN COALESCE(a.orders_count, 0) > 0 THEN 1 ELSE 0 END), 0) AS ordered,
                         COALESCE(SUM(CASE WHEN {$vipSql} THEN 1 ELSE 0 END), 0) AS vip,
                         COALESCE(SUM(CASE WHEN NOT {$vipSql} AND COALESCE(a.completed_count, 0) >= ? THEN 1 ELSE 0 END), 0) AS regular,
                         COALESCE(SUM(a.spent), 0) AS revenue", [$vipO, $vipS, $vipO, $vipS, $regular])
            ->first();

        return view('livewire.admin.customer-list', [
            'customers' => $customers,
            't'         => $t,
            'regularMin' => $regular,
            'vipOrders'  => $vipO,
            'vipSpent'   => $vipS,
        ]);
    }
}
