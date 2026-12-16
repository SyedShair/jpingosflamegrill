<?php

namespace App\Services\Dojo;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentRefund;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Refunds for Dojo card payments. A separate, self-contained class: it does not
 * change or depend on your checkout / webhook code, only on the payments table.
 */
class DojoRefundService
{
    public static function toMinor(float|int|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** What the customer paid, in pence. */
    public function paidMinor(Payment $payment): int
    {
        $amount = $payment->getAttribute('amount') ?? Order::whereKey($payment->order_id)->value('total') ?? 0;

        return self::toMinor($amount);
    }

    /** Pence already refunded, or reserved by a refund still waiting for Dojo's answer. */
    public function refundedMinor(int $paymentId, bool $succeededOnly = false): int
    {
        $statuses = $succeededOnly ? ['succeeded'] : ['pending', 'succeeded'];

        return (int) PaymentRefund::where('payment_id', $paymentId)
            ->whereIn('status', $statuses)
            ->get()
            ->sum(fn ($r) => self::toMinor($r->amount));
    }

    /** Pence that can still be refunded. */
    public function refundableMinor(Payment $payment): int
    {
        if ($payment->provider !== 'dojo' || $payment->status !== config('dojo.payment_status_paid', 'paid')) {
            return 0;
        }

        return max(0, $this->paidMinor($payment) - $this->refundedMinor($payment->id));
    }

    /**
     * Refund (part of) a payment.
     *
     * The amount is RESERVED (a "pending" refund row, inside a row lock) before Dojo is
     * called, so a double click or two admins at once cannot refund twice, and Dojo also
     * receives a unique IdempotencyKey.
     *
     * @throws RuntimeException  message is safe to show to staff
     */
    public function refund(Payment $payment, float|int|string $amount, string $reason, ?string $notes, ?int $userId, bool $cancelOrder = false): PaymentRefund
    {
        $minor = self::toMinor($amount);

        if ($minor < 1) {
            throw new RuntimeException('Enter an amount above £0.00.');
        }

        $refund = DB::transaction(function () use ($payment, $minor, $reason, $notes, $userId) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked || $locked->provider !== 'dojo' || ! $locked->provider_reference) {
                throw new RuntimeException('This payment was not taken through Dojo, so it cannot be refunded here.');
            }

            if ($locked->status === config('dojo.payment_status_refunded', 'refunded')) {
                throw new RuntimeException('This payment has already been fully refunded.');
            }

            if ($locked->status !== config('dojo.payment_status_paid', 'paid')) {
                throw new RuntimeException('Only a paid card payment can be refunded.');
            }

            $left = $this->refundableMinor($locked);

            if ($minor > $left) {
                throw new RuntimeException('You can refund at most £' . number_format($left / 100, 2) . ' on this payment.');
            }

            return PaymentRefund::create([
                'payment_id'      => $locked->id,
                'order_id'        => $locked->order_id,
                'amount'          => $minor / 100,
                'currency'        => config('dojo.currency', 'GBP'),
                'reason'          => $reason,
                'notes'           => $notes,
                'status'          => 'pending',
                'idempotency_key' => (string) Str::uuid(),
                'refunded_by'     => $userId,
            ]);
        });

        $payment = $payment->fresh();

        try {
            $res = $this->http()
                ->withHeaders(['IdempotencyKey' => $refund->idempotency_key])
                ->post('/payment-intents/' . urlencode($payment->provider_reference) . '/refunds', array_filter([
                    'amount'       => $minor,
                    'refundReason' => $reason,
                    'notes'        => $notes,
                ], fn ($v) => $v !== null && $v !== ''))
                ->throw()
                ->json();
        } catch (RequestException $e) {
            // Dojo said no: nothing was refunded, so free the reserved amount.
            $msg = (string) ($e->response?->json('message') ?? $e->response?->json('errors.0.message') ?? $e->getMessage());
            $refund->update(['status' => 'failed', 'error' => mb_substr($msg, 0, 500)]);
            $this->event($payment->id, 'refund_failed', null, ['refund_id' => $refund->id, 'error' => $msg]);
            Log::warning('Dojo refund rejected', ['payment' => $payment->id, 'error' => $msg]);

            throw new RuntimeException('Dojo declined the refund: ' . $msg);
        } catch (ConnectionException $e) {
            // We cannot know whether Dojo got it. Keep the amount reserved so nobody refunds twice.
            Log::error('Dojo refund: no answer', ['payment' => $payment->id, 'refund' => $refund->id, 'error' => $e->getMessage()]);

            throw new RuntimeException('Dojo did not answer. The refund may or may not have gone through, so the amount is held. Check the payment in your Dojo dashboard before trying again.');
        }

        DB::transaction(function () use ($refund, $payment, $res, $cancelOrder) {
            $refund->update([
                'status'             => 'succeeded',
                'provider_refund_id' => $res['refundId'] ?? null,
                'error'              => null,
            ]);

            $total = $this->refundedMinor($payment->id, true);
            $full  = $total >= $this->paidMinor($payment);

            $update = ['refunded_amount' => $total / 100];
            if ($full) {
                $update['status'] = config('dojo.payment_status_refunded', 'refunded');
            }
            Payment::whereKey($payment->id)->update($update);

            if ($full && $cancelOrder) {
                Order::whereKey($payment->order_id)->update(['status' => config('dojo.order_status_cancelled', 'cancelled')]);
            }

            $this->event($payment->id, 'refund', $full ? 'Refunded' : 'Partially refunded', [
                'refund_id'   => $refund->id,
                'dojo_refund' => $res['refundId'] ?? null,
                'amount'      => (float) $refund->amount,
                'reason'      => $refund->reason,
                'by'          => $refund->refunded_by,
            ]);
        });

        return $refund->fresh();
    }

    private function http(): PendingRequest
    {
        $key = config('dojo.secret_key');

        if (! $key) {
            throw new RuntimeException('DOJO_SECRET_KEY is not set in .env');
        }

        return Http::baseUrl(config('dojo.base_url', 'https://api.dojo.tech'))
            ->withHeaders([
                'Authorization' => 'Basic ' . $key,   // Dojo wants the literal key, not base64
                'version'       => config('dojo.version', '2024-02-05'),
            ])
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    private function event(int $paymentId, string $type, ?string $status, array $payload): void
    {
        DB::table('payment_events')->insert([
            'payment_id' => $paymentId,
            'event_id'   => null,
            'type'       => $type,
            'status'     => $status,
            'payload'    => json_encode($payload),
            'created_at' => now(),
        ]);
    }
}
