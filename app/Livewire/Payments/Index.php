<?php

namespace App\Livewire\Payments;

use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Services\Dojo\DojoRefundService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin > Payments: every Dojo card payment, today's takings, refunds.
 * A standalone page - it reads the payments / orders tables and does not
 * change the Orders manager or the checkout.
 */
class Index extends Component
{
    use WithPagination;

    /** Bootstrap-styled page links (fits the admin theme, wraps on phones). */
    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    public string $statusFilter = '';

    /** today | 7d | 30d | all */
    public string $period = 'today';

    public ?int $selectedPaymentId = null;

    // ---- Refund form (inside the payment popup) ----
    public bool $showRefundForm = false;
    public bool $confirmingRefund = false;
    public string $refundAmount = '';
    public string $refundReason = 'Customer request';
    public string $refundNotes = '';
    public bool $refundCancelOrder = false;
    public string $refundError = '';

    protected $queryString = [
        'search'       => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'period'       => ['except' => 'today'],
    ];

    public const REFUND_REASONS = [
        'Customer request',
        'Order cancelled',
        'Item unavailable',
        'Wrong or missing item',
        'Duplicate payment',
        'Other',
    ];

    // Go back to page 1 whenever a filter changes, so "page 3" never lands on an empty page.
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPeriod(): void
    {
        $this->resetPage();
    }

    public function setPeriod(string $period): void
    {
        $this->period = in_array($period, ['today', '7d', '30d', 'all'], true) ? $period : 'today';
        $this->resetPage();
    }

    public function viewPayment(int $paymentId): void
    {
        $this->selectedPaymentId = $paymentId;
        $this->resetRefundForm();
    }

    public function closeDetail(): void
    {
        $this->selectedPaymentId = null;
        $this->resetRefundForm();
    }

    // =====================================================================
    //  LIST + FILTERS
    // =====================================================================

    private function baseQuery()
    {
        $from = match ($this->period) {
            'today' => today(),
            '7d'    => today()->subDays(6),
            '30d'   => today()->subDays(29),
            default => null,
        };

        return DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('payments.provider', 'dojo')
            ->when($from, fn ($q) => $q->where('payments.created_at', '>=', $from->copy()->startOfDay()))
            ->when($this->search !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('orders.order_number', 'like', $term)
                      ->orWhere('orders.email', 'like', $term)
                      ->orWhere('orders.first_name', 'like', $term)
                      ->orWhere('orders.last_name', 'like', $term)
                      ->orWhere('payments.card_last4', 'like', $term)
                      ->orWhere('payments.provider_reference', 'like', $term);
                });
            })
            ->when($this->statusFilter === 'partial', fn ($q) => $q
                ->where('payments.status', config('dojo.payment_status_paid', 'paid'))
                ->where('payments.refunded_amount', '>', 0))
            ->when($this->statusFilter !== '' && $this->statusFilter !== 'partial', fn ($q) => $q->where('payments.status', $this->statusFilter))
            ->select([
                'payments.id', 'payments.status', 'payments.card_brand', 'payments.card_last4',
                'payments.provider_reference', 'payments.provider_status', 'payments.auth_code',
                'payments.refunded_amount', 'payments.paid_at', 'payments.failure_reason',
                'payments.created_at as started_at',
                'orders.id as order_id', 'orders.order_number', 'orders.first_name', 'orders.last_name',
                'orders.email', 'orders.phone', 'orders.total', 'orders.status as order_status',
            ])
            ->orderByDesc('payments.id');
    }

    /** Card takings for today. Refunds count on the day they were made. */
    private function dojoToday(): array
    {
        $today = today()->toDateString();

        $taken = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('payments.provider', 'dojo')
            ->whereDate('payments.paid_at', $today)
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(orders.total), 0) as t')
            ->first();

        $refunded = DB::table('payment_refunds')
            ->where('status', 'succeeded')
            ->whereDate('created_at', $today)
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(amount), 0) as t')
            ->first();

        $awaiting = DB::table('payments')
            ->where('provider', 'dojo')
            ->where('status', config('dojo.payment_status_pending', 'pending'))
            ->whereDate('created_at', $today)
            ->count();

        return [
            'taken_total'    => (float) $taken->t,
            'taken_count'    => (int) $taken->c,
            'refunded_total' => (float) $refunded->t,
            'refunded_count' => (int) $refunded->c,
            'net'            => (float) $taken->t - (float) $refunded->t,
            'awaiting'       => $awaiting,
        ];
    }

    /** Download the CURRENT filtered list as a spreadsheet-friendly CSV. */
    public function exportCsv(): StreamedResponse
    {
        $rows = $this->baseQuery()->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order', 'Customer', 'Email', 'Amount', 'Status', 'Refunded', 'Card', 'Dojo reference', 'Started', 'Paid at']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->order_number,
                    trim($r->first_name . ' ' . $r->last_name),
                    $r->email,
                    number_format((float) $r->total, 2, '.', ''),
                    $r->status,
                    number_format((float) $r->refunded_amount, 2, '.', ''),
                    trim(($r->card_brand ? $r->card_brand . ' ' : '') . ($r->card_last4 ? '**** ' . $r->card_last4 : '')),
                    $r->provider_reference,
                    $r->started_at,
                    $r->paid_at,
                ]);
            }

            fclose($out);
        }, 'dojo-payments-' . now()->format('Y-m-d-His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    // =====================================================================
    //  REFUNDS
    // =====================================================================

    /**
     * Who may refund? If your app defines a Gate called "refund-payments"
     * (Gate::define('refund-payments', fn ($user) => ...)) that decides.
     * If not, any logged-in admin can - /admin is already behind auth.
     */
    private function userCanRefund(): bool
    {
        if (! auth()->check()) {
            return false;
        }

        return Gate::has('refund-payments') ? Gate::allows('refund-payments') : true;
    }

    private function selectedPayment(): ?Payment
    {
        return $this->selectedPaymentId ? Payment::find($this->selectedPaymentId) : null;
    }

    public function openRefundForm(DojoRefundService $refunds): void
    {
        $payment = $this->selectedPayment();

        if (! $payment) {
            return;
        }

        $this->resetRefundForm();
        $this->showRefundForm = true;
        $this->refundAmount = number_format($refunds->refundableMinor($payment) / 100, 2, '.', '');
    }

    public function fillFullRefund(DojoRefundService $refunds): void
    {
        if ($payment = $this->selectedPayment()) {
            $this->refundAmount = number_format($refunds->refundableMinor($payment) / 100, 2, '.', '');
        }
    }

    public function cancelRefundForm(): void
    {
        $this->resetRefundForm();
    }

    /** Step 1: check the numbers, then show the "are you sure?" screen. */
    public function reviewRefund(DojoRefundService $refunds): void
    {
        $this->refundError = '';
        $this->confirmingRefund = false;

        if (! $this->userCanRefund()) {
            $this->refundError = 'You do not have permission to refund payments.';
            return;
        }

        $payment = $this->selectedPayment();

        if (! $payment) {
            $this->refundError = 'This payment could not be found.';
            return;
        }

        $minor = $this->parsedRefundMinor();

        if ($minor < 1) {
            $this->refundError = 'Enter the amount in pounds and pence with a dot, for example 12.50.';
            return;
        }

        $left = $refunds->refundableMinor($payment);

        if ($minor > $left) {
            $this->refundError = $left > 0
                ? 'You can refund at most £' . number_format($left / 100, 2) . ' on this payment.'
                : 'Nothing is left to refund on this payment.';
            return;
        }

        if (! in_array($this->refundReason, self::REFUND_REASONS, true)) {
            $this->refundError = 'Choose a reason for the refund.';
            return;
        }

        $this->confirmingRefund = true;
    }

    public function backToRefundForm(): void
    {
        $this->confirmingRefund = false;
    }

    /** Step 2: really send it to Dojo. */
    public function processRefund(DojoRefundService $refunds): void
    {
        $this->refundError = '';

        if (! $this->userCanRefund()) {
            $this->refundError = 'You do not have permission to refund payments.';
            $this->confirmingRefund = false;
            return;
        }

        $payment = $this->selectedPayment();

        if (! $payment) {
            $this->refundError = 'This payment could not be found.';
            $this->confirmingRefund = false;
            return;
        }

        try {
            $refund = $refunds->refund(
                $payment,
                $this->parsedRefundMinor() / 100,
                $this->refundReason,
                trim($this->refundNotes) !== '' ? trim($this->refundNotes) : null,
                auth()->id(),
                $this->refundCancelOrder,
            );
        } catch (\RuntimeException $e) {
            $this->refundError = $e->getMessage();
            $this->confirmingRefund = false;
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
            return;
        } catch (\Throwable $e) {
            report($e);
            $this->refundError = 'Something went wrong while refunding. Check the payment in Dojo before trying again.';
            $this->confirmingRefund = false;
            return;
        }

        $msg = 'Refunded £' . number_format((float) $refund->amount, 2) . ' to the customer\'s card.';

        session()->flash('status-message', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
        $this->resetRefundForm();
    }

    private function resetRefundForm(): void
    {
        $this->showRefundForm = false;
        $this->confirmingRefund = false;
        $this->refundAmount = '';
        $this->refundReason = 'Customer request';
        $this->refundNotes = '';
        $this->refundCancelOrder = false;
        $this->refundError = '';
    }

    private function parsedRefundMinor(): int
    {
        // Strict on purpose: "12,50" must NOT silently become 1250. Pounds and pence with a dot only.
        $clean = str_replace(['£', ' '], '', $this->refundAmount);

        return preg_match('/^\d{1,6}(\.\d{1,2})?$/', $clean) ? DojoRefundService::toMinor($clean) : 0;
    }

    // =====================================================================

    public function render(DojoRefundService $refundService)
    {
        $payments = $this->baseQuery()->paginate(20);

        $detail = null;
        $refundable = 0.0;
        $refunds = collect();
        $events = collect();

        if ($this->selectedPaymentId) {
            $detail = (clone $this->baseQueryAnyPeriod())->where('payments.id', $this->selectedPaymentId)->first();

            if ($detail) {
                $model = Payment::find($detail->id);
                $refundable = $model ? $refundService->refundableMinor($model) / 100 : 0.0;
                $refunds = PaymentRefund::with('admin')->where('payment_id', $detail->id)->latest('id')->get();
                $events = DB::table('payment_events')->where('payment_id', $detail->id)->orderByDesc('id')->limit(20)->get();
            }
        }

        return view('livewire.payments.index', [
            'payments'      => $payments,
            'detail'        => $detail,
            'dojoToday'     => $this->dojoToday(),
            'refundable'    => $refundable,
            'refunds'       => $refunds,
            'events'        => $events,
            'refundReasons' => self::REFUND_REASONS,
            'canRefund'     => $this->userCanRefund(),
        ]);
    }

    /** Same as the list query but ignoring the date/search/status filters (used for the open popup). */
    private function baseQueryAnyPeriod()
    {
        return DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('payments.provider', 'dojo')
            ->select([
                'payments.id', 'payments.status', 'payments.card_brand', 'payments.card_last4',
                'payments.provider_reference', 'payments.provider_status', 'payments.auth_code',
                'payments.refunded_amount', 'payments.paid_at', 'payments.failure_reason',
                'payments.created_at as started_at',
                'orders.id as order_id', 'orders.order_number', 'orders.first_name', 'orders.last_name',
                'orders.email', 'orders.phone', 'orders.total', 'orders.status as order_status',
            ]);
    }
}