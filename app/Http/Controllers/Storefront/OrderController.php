<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\Dojo\DojoPaymentService;
use App\Services\LoyaltyService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected LoyaltyService $loyalty,
        protected DojoPaymentService $dojo,
    ) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:255'],
            'phone'      => ['required', 'string', 'max:20'],

            // dining = a pre-order table reservation: no address, no fee.
            'order_type' => ['required', 'in:pickup,delivery,dining'],

            'delivery_fee' => ['nullable', 'numeric', 'min:0'],

            'is_pre_order'   => ['boolean'],
            'pre_order_date' => ['required_if:is_pre_order,true', 'nullable', 'date', 'after_or_equal:today'],
            'pre_order_time' => ['required_if:is_pre_order,true', 'nullable', 'date_format:H:i'],

            // Address fields are required only for delivery orders.
            // Pickup and dining send them as null.
            'address'   => ['required_if:order_type,delivery', 'nullable', 'string', 'max:255'],
            'apartment' => ['nullable', 'string', 'max:255'],
            'city'      => ['required_if:order_type,delivery', 'nullable', 'string', 'max:100'],
            'postcode'  => ['required_if:order_type,delivery', 'nullable', 'string', 'max:20'],
            'notes'     => ['nullable', 'string', 'max:1000'],

            'payment_method' => ['required', 'in:cod,card'],

            // Loyalty reward code (optional).
            'coupon_code' => ['nullable', 'string', 'max:32'],
        ]);

        $isCard = $data['payment_method'] === 'card';

        // A card order the customer abandoned earlier in this session (they went
        // back, changed the basket, or pressed "Edit details") is cancelled first,
        // so there is only ever ONE unpaid order per customer.
        if ($staleNumber = $request->session()->pull('pending_card_order')) {
            $stale = Order::where('order_number', $staleNumber)->first();

            if ($stale && $stale->status === config('dojo.order_status_awaiting')) {
                $this->dojo->cancelUnpaid($stale, 'Replaced by a new checkout');
            }
        }

        $cartItems = $this->cart->detailedItems();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'message' => 'Your cart is empty.',
            ], 422);
        }

        $subtotal = $this->cart->subtotal();

        // Minimum order. Enforced here on the server — the checkout page
        // only shows a friendly warning, it can't be relied on. Compared
        // against the food subtotal (deal prices included), before the
        // delivery fee and before any discount code.
        $minimumOrder = (float) (Setting::current()->minimum_order ?? 0);

        if ($minimumOrder > 0 && round((float) $subtotal, 2) < round($minimumOrder, 2)) {
            return response()->json([
                'message' => sprintf(
                    'The minimum order is £%s. Please add £%s more to continue.',
                    number_format($minimumOrder, 2),
                    number_format($minimumOrder - (float) $subtotal, 2)
                ),
            ], 422);
        }

        // Only delivery orders carry a fee. The fee itself comes from the
        // live postcode lookup on the checkout page; pickup, dining and
        // pre-order delivery are all zero.
        $deliveryFee = $data['order_type'] === 'delivery'
            ? (float) ($data['delivery_fee'] ?? 0)
            : 0.0;

        // Discount code. Validated again here on the server: the checkout
        // page's "Apply" button is only a preview, and whatever amount the
        // browser showed is never trusted.
        $coupon   = null;
        $discount = 0.0;

        if (! empty($data['coupon_code'])) {
            $result = $this->loyalty->validateForCheckout($data['coupon_code'], $data['email'], (float) $subtotal);

            if (! $result['valid']) {
                return response()->json(['message' => $result['message']], 422);
            }

            $coupon   = $result['coupon'];
            $discount = $result['discount'];
        }

        $total = $subtotal + $deliveryFee - $discount;

        $order = DB::transaction(function () use ($data, $cartItems, $subtotal, $deliveryFee, $total, $coupon, $discount,$isCard) {

            $order = Order::create([
                // Works for both guest and logged-in customer: a guest
                // simply has no session on the "customer" guard, so this
                // resolves to null, which the orders table allows.
                'customer_id' => Auth::guard('customer')->id(),

                'first_name' => $data['first_name'],
                'last_name'  => $data['last_name'],
                'email'      => $data['email'],
                'phone'      => $data['phone'],
                'address'    => $data['address'] ?? null,
                'apartment'  => $data['apartment'] ?? null,
                'city'       => $data['city'] ?? null,
                'postcode'   => $data['postcode'] ?? null,
                'order_type' => $data['order_type'],
                'notes'      => $data['notes'] ?? null,

                'is_pre_order'   => $data['is_pre_order'] ?? false,
                'pre_order_date' => $data['pre_order_date'] ?? null,
                'pre_order_time' => $data['pre_order_time'] ?? null,

                'subtotal'       => $subtotal,
                'delivery_fee'   => $deliveryFee,
                'discount_total' => $discount,
                'coupon_id'      => $coupon?->id,
                'coupon_code'    => $coupon?->code,
                'total'          => $total,
                // A card order waits as 'awaiting_payment' (invisible to the kitchen)
                // until Dojo confirms the money. Cash orders go straight to 'pending'.
                'status'         => $isCard ? config('dojo.order_status_awaiting') : 'pending',
            ]);

            foreach ($cartItems as $cartItem) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'menu_item_id' => $cartItem->is_bundle ? null : $cartItem->menuItem->id,
                    'deal_id'      => $cartItem->deal_id,
                    'name'         => $cartItem->menuItem->name,
                    'options'      => $cartItem->options->isNotEmpty()
                        ? $cartItem->options->map(fn ($o) => [
                            'name'        => $o->name,
                            'price_delta' => (float) $o->price_delta,
                        ])->values()->all()
                        : null,
                    'unit_price' => $cartItem->unit_price,
                    'quantity'   => $cartItem->quantity,
                    'line_total' => $cartItem->line_total,
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'method'   => $data['payment_method'],
                // COD (and a card payment that has not completed yet) is "pending" until someone actually collects the
                // cash — a separate admin action (mark-as-paid), not
                // something this endpoint can know at placement time.
                'status'   => 'pending',
                'amount'   => $total,
                'currency' => 'GBP',
            ]);

            // Burn the code LAST, inside the same transaction. redeem() is a
            // single conditional UPDATE, so if a double-click or a second tab
            // used it a moment ago this returns false, and throwing here
            // rolls back the order, its items and its payment together.
            if ($coupon && ! $this->loyalty->redeem($coupon, $order)) {
                throw new HttpResponseException(
                    response()->json(['message' => 'This code has already been used.'], 422)
                );
            }

            return $order;
        });

        // Card: the order is saved but NOT confirmed. Keep the basket (so a failed
        // payment can be retried), send no email yet, and hand the browser what it
        // needs to show the Dojo card box right here in the page.
        if ($isCard) {
            return $this->beginCardPayment($request, $order);
        }

        $this->cart->clear();

        // Mail failures shouldn't take down a successful order — the
        // customer has already paid the cart with their time, and the
        // JS front-end only knows "ok" or "error".
        try {
            $adminEmail = Setting::find(1);

            Mail::to($order->email)
                ->when(! empty($adminEmail->email), fn ($mail) => $mail->cc($adminEmail->email))
                ->send(new OrderConfirmationMail($order));
        } catch (\Throwable $e) {
            Log::error('Order confirmation mail failed', [
                'order_number' => $order->order_number,
                'error'        => $e->getMessage(),
            ]);
        }

        return response()->json([
            'order_number'     => $order->order_number,
            'confirmation_url' => route('storefront.order.confirmation', $order->order_number),
        ]);
    }

    /** Create the Dojo payment intent and return the secret the in-page card box needs. */
    private function beginCardPayment(Request $request, Order $order)
    {
        $payment = Payment::where('order_id', $order->id)->latest('id')->first();

        try {
            $intent = $this->dojo->startCardPayment($order, $payment);
        } catch (\Throwable $e) {
            Log::error('Dojo: could not start card payment', ['order' => $order->order_number, 'error' => $e->getMessage()]);

            $this->dojo->cancelUnpaid($order, 'Could not start the card payment', false);

            return response()->json([
                'message' => 'We could not start the card payment just now. Please try again, or choose Cash on Delivery.',
            ], 422);
        }

        $request->session()->put('pending_card_order', $order->order_number);

        return response()->json([
            'requires_payment' => true,
            'order_number'     => $order->order_number,
            'client_secret'    => $intent['clientSessionSecret'],
            'amount_display'   => '£' . number_format((float) $order->total, 2),
            'confirm_url'      => route('storefront.checkout.card.confirm'),
            'cancel_url'       => route('storefront.checkout.card.cancel'),
        ]);
    }

    public function confirmation(Order $order)
    {
        // Guest orders (customer_id is null) stay reachable by anyone with
        // the link — there's no account to check against, same as most
        // guest-checkout confirmation pages.
        //
        // Orders placed while logged in ARE locked to that customer: only
        // the account that placed it can view it. Guessing/sharing the URL
        // isn't enough on its own for those.
        if ($order->customer_id !== null) {
            abort_unless(
                $order->customer_id === Auth::guard('customer')->id(),
                403
            );
        }

        return view('storefront.order-confirmation', [
            'order' => $order->load(['items', 'latestPayment']),
        ]);
    }
}