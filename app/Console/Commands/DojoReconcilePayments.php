<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\Dojo\DojoPaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Safety net. Dojo has no "list payments" endpoint, so we re-check OUR OWN
 * unpaid card payments one by one:
 *   - paid but the webhook never arrived  -> release the order
 *   - never paid and older than N minutes -> cancel the order + Dojo intent
 * Scheduled every 5 minutes (see INSTALL.txt).
 */
class DojoReconcilePayments extends Command
{
    protected $signature = 'dojo:reconcile';

    protected $description = 'Re-check unpaid Dojo card payments and clean up abandoned ones';

    public function handle(DojoPaymentService $payments): int
    {
        $abandonAfter = (int) config('dojo.abandon_after_minutes', 30);
        $fixed = $cancelled = 0;

        Payment::query()
            ->where('provider', 'dojo')
            ->where('status', config('dojo.payment_status_pending'))
            ->whereNotNull('provider_reference')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->orderBy('id')
            ->limit(200)
            ->get()
            ->each(function (Payment $payment) use ($payments, $abandonAfter, &$fixed, &$cancelled) {
                try {
                    $after = $payments->syncPayment($payment);

                    if ($after->status === config('dojo.payment_status_paid')) {
                        $fixed++;

                        return;
                    }

                    if ($after->status === config('dojo.payment_status_pending')
                        && $payment->created_at->lte(now()->subMinutes($abandonAfter))
                        && $payment->order) {
                        $payments->cancelUnpaid($payment->order, "Abandoned (unpaid after {$abandonAfter} minutes)");
                        $cancelled++;
                    }
                } catch (\Throwable $e) {
                    Log::warning('dojo:reconcile failed for a payment', ['payment' => $payment->id, 'error' => $e->getMessage()]);
                }
            });

        $this->info("Reconciled. Recovered paid: {$fixed}. Cancelled abandoned: {$cancelled}.");

        return self::SUCCESS;
    }
}
