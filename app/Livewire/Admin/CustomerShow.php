<?php

namespace App\Livewire\Admin;

use App\Models\LoyaltyCoupon;
use App\Services\Customers\CustomerSegments;
use App\Services\GiftPoints\PointsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin > Customers > one customer: details, everything they ordered, what they order most, points and vouchers. */
#[Layout('layouts.app')]
class CustomerShow extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public int $customerId;

    #[Url(as: 'status')]
    public string $statusFilter = 'all';

    public bool $editing = false;
    public string $firstName = '';
    public string $lastName = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';
    public string $apartment = '';
    public string $city = '';
    public string $postcode = '';

    public ?string $flash = null;

    public function mount(int $customer): void
    {
        $this->customerId = $customer;
        abort_unless($this->row(), 404);
        $this->fill_form();
    }

    private function row()
    {
        return DB::table('customers')->where('id', $this->customerId)->first();
    }

    private function fill_form(): void
    {
        $c = $this->row();
        $this->firstName = (string) $c->first_name;
        $this->lastName  = (string) $c->last_name;
        $this->email     = (string) $c->email;
        $this->phone     = (string) ($c->phone ?? '');
        $this->address   = (string) ($c->address ?? '');
        $this->apartment = (string) ($c->apartment ?? '');
        $this->city      = (string) ($c->city ?? '');
        $this->postcode  = (string) ($c->postcode ?? '');
    }

    public function updatingStatusFilter(): void { $this->resetPage(); }

    public function startEdit(): void { $this->fill_form(); $this->resetValidation(); $this->editing = true; $this->flash = null; }
    public function cancelEdit(): void { $this->editing = false; $this->resetValidation(); }

    public function save(): void
    {
        $this->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName'  => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($this->customerId)],
            'phone'     => ['nullable', 'string', 'max:255'],
            'address'   => ['nullable', 'string', 'max:255'],
            'apartment' => ['nullable', 'string', 'max:255'],
            'city'      => ['nullable', 'string', 'max:255'],
            'postcode'  => ['nullable', 'string', 'max:255'],
        ]);

        DB::table('customers')->where('id', $this->customerId)->update([
            'first_name' => trim($this->firstName),
            'last_name'  => trim($this->lastName),
            'email'      => strtolower(trim($this->email)),
            'phone'      => trim($this->phone) ?: null,
            'address'    => trim($this->address) ?: null,
            'apartment'  => trim($this->apartment) ?: null,
            'city'       => trim($this->city) ?: null,
            'postcode'   => trim($this->postcode) ?: null,
            'updated_at' => now(),
        ]);

        $this->editing = false;
        $this->flash = 'Customer details saved.';
    }

    public function markVerified(): void
    {
        DB::table('customers')->where('id', $this->customerId)->whereNull('email_verified_at')->update(['email_verified_at' => now(), 'updated_at' => now()]);
        $this->flash = 'Email marked as verified.';
    }

    public function statusOf($voucher): array
    {
        if ($voucher->used_at)   { return ['Used', 'secondary']; }
        if ($voucher->voided_at) { return ['Cancelled', 'danger']; }
        if ($voucher->expires_at && $voucher->expires_at->isPast()) { return ['Expired', 'warning']; }

        return ['Unused', 'success'];
    }

    public function render(PointsService $points)
    {
        $c = $this->row();
        abort_unless($c, 404);

        $s = DB::table('orders')->where('customer_id', $this->customerId)
            ->selectRaw("COUNT(*) AS orders_count,
                         COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_count,
                         COALESCE(SUM(CASE WHEN status IN ('cancelled','canceled','rejected') THEN 1 ELSE 0 END), 0) AS cancelled_count,
                         COALESCE(SUM(CASE WHEN status = 'completed' THEN total ELSE 0 END), 0) AS spent,
                         MIN(created_at) AS first_order_at, MAX(created_at) AS last_order_at")
            ->first();

        $completed = (int) $s->completed_count;
        $spent     = (float) $s->spent;
        [$tagLabel, $tagColour] = CustomerSegments::tag($completed, $spent);

        $ordersQ = DB::table('orders')->where('customer_id', $this->customerId);
        if ($this->statusFilter !== 'all') {
            $this->statusFilter === 'cancelled'
                ? $ordersQ->whereIn('status', ['cancelled', 'canceled', 'rejected'])
                : $ordersQ->where('status', $this->statusFilter);
        }
        $orders = $ordersQ->orderByDesc('id')->paginate(10);

        // what they order most (only if the order-items table has the columns we need)
        $topItems = collect();
        try {
            if (Schema::hasTable('order_items') && Schema::hasColumns('order_items', ['order_id', 'name', 'quantity'])) {
                $topItems = DB::table('order_items as i')
                    ->join('orders as o', 'o.id', '=', 'i.order_id')
                    ->where('o.customer_id', $this->customerId)
                    ->whereNotIn('o.status', ['cancelled', 'canceled', 'rejected'])
                    ->groupBy('i.name')
                    ->selectRaw('i.name, SUM(i.quantity) AS qty, COUNT(DISTINCT o.id) AS in_orders')
                    ->orderByDesc('qty')->limit(8)->get();
            }
        } catch (\Throwable $e) {
            $topItems = collect();
        }

        // points + vouchers
        $balance  = $points->balance($this->customerId);
        $lifetime = $points->lifetime($this->customerId);
        $couponIds = DB::table('customer_points')->where('customer_id', $this->customerId)->whereNotNull('coupon_id')->pluck('coupon_id');
        $vouchers  = $couponIds->isEmpty() ? collect() : LoyaltyCoupon::whereIn('id', $couponIds)->orderByDesc('id')->get();

        return view('livewire.admin.customer-show', [
            'c'         => $c,
            's'         => $s,
            'tagLabel'  => $tagLabel,
            'tagColour' => $tagColour,
            'lapsed'    => CustomerSegments::lapsed($completed, $s->last_order_at),
            'avg'       => $completed > 0 ? $spent / $completed : 0,
            'orders'    => $orders,
            'topItems'  => $topItems,
            'balance'   => $balance,
            'lifetime'  => $lifetime,
            'vouchers'  => $vouchers,
        ]);
    }
}
