<?php

namespace App\Services\Dojo;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\LoyaltyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * All the rules for moving an order + payment through a card payment.
 * Every method is safe to call more than once (webhook, return page and the
 * reconcile job can all race each other).
 */
class DojoPaymentService
{
    public function __construct(private DojoClient $dojo, private LoyaltyService $loyalty) {}

    public static function toMinorUnits(float|int|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** Create the Dojo payment intent for an order already saved as awaiting_payment. */
    public function startCardPayment(Order $order, Payment $payment): array
    {
       $intent = $this->dojo->createPaymentIntent([
    'amount'              => ['value' => self::toMinorUnits($order->total), 'currencyCode' => config('dojo.currency')],
    'reference'           => (string) $order->order_number,
    'paymentMethods'      => ['Card'],
    'generateRemoteToken' => true,   // required in API version 2024-02-05, or no clientSessionSecret is returned
]);

        // Query-builder update: bypasses $fillable, so it works whatever the Payment model allows.
        Payment::whereKey($payment->id)->update([
            'provider'           => 'dojo',
            'provider_reference' => $intent['id'],
            'provider_status'    => $intent['status'] ?? 'Created',
        ]);

        $this->event($payment->id, 'intent_created', $intent['status'] ?? 'Created', ['intent_id' => $intent['id']]);

        return $intent;
    }

    /** Pull the CURRENT truth from Dojo and apply it. */
    public function syncPayment(Payment $payment): Payment
    {
        if (! $payment->provider_reference) {
            return $payment;
        }

        return $this->applyIntent($payment, $this->dojo->getPaymentIntent($payment->provider_reference));
    }

    public function applyIntent(Payment $payment, array $intent, string $source = 'sync'): Payment
    {
        $status = (string) ($intent['status'] ?? '');

        Payment::whereKey($payment->id)->update(['provider_status' => $status]);

        switch ($status) {
            case 'Captured':
                $this->markPaid($payment, $intent);
                break;

            case 'Refunded':
            case 'Reversed':
                Payment::whereKey($payment->id)->update([
                    'status'          => config('dojo.payment_status_refunded'),
                    'refunded_amount' => $this->refundedPounds($intent, $payment),
                ]);
                $this->event($payment->id, $source, $status, ['intent' => $intent]);
                break;

            case 'Canceled':
            case 'Cancelled':
                $fresh = $payment->fresh();
                if ($fresh && $fresh->status === config('dojo.payment_status_pending') && $fresh->order) {
                    $this->cancelUnpaid($fresh->order, 'Payment cancelled at Dojo', false);
                }
                break;
        }

        return $payment->fresh();
    }

    /**
     * Captured -> release the order to the kitchen. Returns true only on the
     * call that actually did it, so the confirmation email is sent exactly once.
     */
    public function markPaid(Payment $payment, array $intent): bool
    {
        $released = DB::transaction(function () use ($payment, $intent) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked || $locked->status === config('dojo.payment_status_paid')) {
                return false;
            }

            $expected = self::toMinorUnits($locked->amount);
            $paid     = (int) ($intent['amount']['value'] ?? -1);

            if ($paid !== $expected) {
                // Never release an order whose paid amount does not match.
                Log::error('Dojo: captured amount does not match payment', ['payment' => $locked->id, 'expected' => $expected, 'paid' => $paid]);
                Payment::whereKey($locked->id)->update(['failure_reason' => "Amount mismatch: expected {$expected}, Dojo says {$paid}"]);
                $this->event($locked->id, 'amount_mismatch', 'Captured', ['expected' => $expected, 'paid' => $paid]);

                return false;
            }

            $details = $intent['paymentDetails'] ?? [];
            $card    = $details['card'] ?? [];

            Payment::whereKey($locked->id)->update([
                'status'          => config('dojo.payment_status_paid'),
                'provider_status' => 'Captured',
                'paid_at'         => now(),
                'auth_code'       => $details['authCode'] ?? null,
                'card_brand'      => $card['cardType'] ?? ($card['scheme'] ?? null),
                'card_last4'      => isset($card['cardNumber']) ? substr(preg_replace('/\D/', '', $card['cardNumber']), -4) : null,
                'failure_reason'  => null,
            ]);

            Order::whereKey($locked->order_id)
                ->where('status', config('dojo.order_status_awaiting'))
                ->update(['status' => config('dojo.order_status_paid')]);

            $this->event($locked->id, 'paid', 'Captured', ['transaction' => $details['transactionId'] ?? null, 'auth' => $details['authCode'] ?? null]);

            return true;
        });

        if ($released) {
            $this->sendConfirmation(Order::find($payment->order_id));
        }

        return $released;
    }

    /** Abandoned / declined / customer pressed "Edit details": nothing was paid. */
    public function cancelUnpaid(Order $order, string $reason, bool $cancelAtDojo = true): void
    {
        $payment = Payment::where('order_id', $order->id)->latest('id')->first();

        // Never touch an order that has been paid.
        if (! $payment || $payment->status === config('dojo.payment_status_paid')) {
            return;
        }

        if ($cancelAtDojo && $payment->provider_reference) {
            try {
                $this->dojo->cancelPaymentIntent($payment->provider_reference);
            } catch (\Throwable $e) {
                Log::warning('Dojo: could not cancel intent', ['intent' => $payment->provider_reference, 'error' => $e->getMessage()]);
            }
        }

        DB::transaction(function () use ($order, $payment, $reason) {
            Order::whereKey($order->id)
                ->where('status', config('dojo.order_status_awaiting'))
                ->update(['status' => config('dojo.order_status_cancelled')]);

            Payment::whereKey($payment->id)->update([
                'status'          => config('dojo.payment_status_cancelled'),
                'failure_reason'  => $reason,
            ]);
        });

        // Give the discount code back so the customer can use it again.
        if (method_exists($this->loyalty, 'release')) {
            try {
                $this->loyalty->release($order);
            } catch (\Throwable $e) {
                Log::warning('Dojo: coupon release failed', ['order' => $order->id, 'error' => $e->getMessage()]);
            }
        }

        $this->event($payment->id, 'cancelled', null, ['reason' => $reason]);
    }

    public function sendConfirmation(?Order $order): void
    {
        if (! $order) {
            return;
        }

        try {
            $admin = Setting::find(1);

            Mail::to($order->email)
                ->when(! empty($admin->email), fn ($mail) => $mail->cc($admin->email))
                ->send(new OrderConfirmationMail($order));
        } catch (\Throwable $e) {
            Log::error('Order confirmation mail failed', ['order_number' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }

    /** Audit row. $eventId (Dojo evt_...) is unique, so a replayed webhook is detected. */
    public function event(?int $paymentId, string $type, ?string $status, array $payload = [], ?string $eventId = null): bool
    {
        return (bool) DB::table('payment_events')->insertOrIgnore([
            'payment_id' => $paymentId,
            'event_id'   => $eventId,
            'type'       => $type,
            'status'     => $status,
            'payload'    => json_encode($payload),
            'created_at' => now(),
        ]);
    }

    private function refundedPounds(array $intent, Payment $payment): float
    {
        $r = $intent['refundedAmount'] ?? null;
        $minor = is_array($r) ? (int) ($r['value'] ?? 0) : (int) $r;

        return $minor > 0 ? $minor / 100 : (float) $payment->amount;
    }
}
