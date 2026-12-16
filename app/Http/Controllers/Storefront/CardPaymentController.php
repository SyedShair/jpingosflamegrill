<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CartService;
use App\Services\Dojo\DojoClient;
use App\Services\Dojo\DojoPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Called by the checkout page while the customer is paying IN the page. */
class CardPaymentController extends Controller
{
    public function __construct(
        private DojoClient $dojo,
        private DojoPaymentService $payments,
        private CartService $cart,
    ) {}

    /**
     * The browser says "the card box finished". We never trust that - we ask
     * Dojo for the real status of the payment intent.
     */
    public function confirm(Request $request)
    {
        $order = $this->sessionOrder($request);

        if (! $order) {
            return response()->json(['status' => 'error', 'message' => 'Your checkout session has expired. Please start again.'], 409);
        }

        $payment = Payment::where('order_id', $order->id)->latest('id')->first();

        try {
            if ($payment && $payment->status !== config('dojo.payment_status_paid')) {
                $payment = $this->payments->syncPayment($payment);
            }
        } catch (\Throwable $e) {
            Log::error('Dojo confirm: status lookup failed', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['status' => 'pending']);   // browser retries a couple of times
        }

        if ($payment && $payment->status === config('dojo.payment_status_paid')) {
            $this->cart->clear();
            $request->session()->forget('pending_card_order');

            return response()->json([
                'status'           => 'paid',
                'confirmation_url' => route('storefront.order.confirmation', $order->order_number),
            ]);
        }

        // Dojo never marks an intent "declined": it stays Created so the customer can try another card.
        return response()->json([
            'status'  => ($payment->provider_status ?? 'Created') === 'Created' ? 'unpaid' : 'pending',
            'message' => 'The payment was not completed. You have not been charged.',
        ]);
    }

    /** "Edit details" - throw away the unpaid order so the customer can change anything. */
    public function cancel(Request $request)
    {
        if ($order = $this->sessionOrder($request)) {
            $this->payments->cancelUnpaid($order, 'Customer edited details before paying');
        }

        $request->session()->forget('pending_card_order');

        return response()->json(['ok' => true]);
    }

    private function sessionOrder(Request $request): ?Order
    {
        $number = $request->session()->get('pending_card_order');

        return $number ? Order::where('order_number', $number)->first() : null;
    }
}
