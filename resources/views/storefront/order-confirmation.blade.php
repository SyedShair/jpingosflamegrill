@extends('storefront.layouts.app')

@section('title', 'Order Confirmed | ' . config('app.name', 'Restaurant'))

@section('content')

<style>
    .jp-thanks {
        --t-bg: #1C2224; --t-surface: #283033; --t-border: #3A4549;
        --t-red: #D22027; --t-red-text: #EF4B52; --t-cream: #F6EFE4;
        --t-muted: #9BA7AB; --t-amber: #F2A33A; --t-green: #2FB171;
        color: var(--t-cream);
    }
    .jp-thanks h1, .jp-thanks h5 { color: var(--t-cream); }
    .jp-thanks h5 {
        font-size: 13px; letter-spacing: .12em; text-transform: uppercase;
        color: var(--t-muted); font-weight: 700; margin-bottom: 10px;
    }
    .jp-thanks p { color: var(--t-cream); }
    .jp-thanks .text-muted { color: var(--t-muted) !important; }
    .jp-thanks strong { color: #fff; }

    .jp-check {
        width: 76px; height: 76px; border-radius: 50%; margin: 0 auto;
        display: flex; align-items: center; justify-content: center;
        font-size: 36px; color: #fff; background: var(--t-red);
        box-shadow: 0 0 0 8px rgba(210,32,39,.18), 0 10px 28px rgba(210,32,39,.35);
    }
    .jp-thanks .order-no { color: var(--t-red-text); }

    .jp-sched {
        display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px;
        background: rgba(242,163,58,.10); border: 1px solid rgba(242,163,58,.45);
        border-left: 4px solid var(--t-amber); border-radius: 8px;
    }
    .jp-sched i { color: var(--t-amber); margin-top: 3px; }
    .jp-sched p { margin: 0; }
    .jp-sched .jp-sched-title { font-weight: 700; color: var(--t-amber); margin-bottom: 4px; }

    .jp-thanks .table {
        --bs-table-bg: var(--t-surface); --bs-table-color: var(--t-cream);
        --bs-table-border-color: var(--t-border);
        color: var(--t-cream); background: var(--t-surface); border-color: var(--t-border);
    }
    .jp-thanks .table > :not(caption) > * > * {
        background: var(--t-surface); color: var(--t-cream); border-color: var(--t-border);
    }
    .jp-thanks .table thead th {
        background: #111315; color: var(--t-muted); font-size: 12px;
        letter-spacing: .1em; text-transform: uppercase; border-bottom: 2px solid var(--t-red);
    }

    /* Category heading row inside the items table */
    .jp-thanks .table > tbody > tr.jp-cat-row > td {
        background: rgba(210,32,39,.10); color: var(--t-cream);
        font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase;
        border-left: 3px solid var(--t-red); padding-top: 8px; padding-bottom: 8px;
    }
    .jp-thanks .jp-cat-row .jp-cat-count { font-weight: 400; color: var(--t-muted); }

    .jp-panel {
        background: var(--t-surface); border: 1px solid var(--t-border);
        border-radius: 10px; padding: 18px 20px; height: 100%;
    }
    .jp-pay-badge {
        display: inline-block; padding: 3px 11px; border-radius: 20px;
        font-size: 12px; font-weight: 700; color: #111315; margin-left: 6px;
    }
    .jp-total {
        font-size: 26px; font-weight: 800; color: var(--t-red-text); margin: 0;
    }
    .jp-thanks .jp-btn {
        display: inline-block; padding: 13px 34px; background: var(--t-red); color: #fff;
        font-weight: 700; letter-spacing: .04em; border-radius: 6px; text-decoration: none;
        transition: background .2s, transform .2s;
    }
    .jp-thanks .jp-btn:hover { background: #A9181E; color: #fff; transform: translateY(-1px); }
</style>

@php
    $isDelivery = $order->order_type === 'delivery';
    $isPickup   = $order->order_type === 'pickup';
    $isDining   = $order->order_type === 'dining';

    $detailsHeading = $isDining
        ? 'Reservation details'
        : ($isPickup ? 'Pickup details' : 'Delivery details');

    $lead = $isDining
        ? 'Your table is booked. We look forward to seeing you.'
        : ($isPickup
            ? "We'll text you when your order is ready to collect."
            : "Your order is being prepared and will be on its way soon.");

    $paymentMethodLabels = [
        'cod'  => 'Cash on Delivery',
        'card' => 'Card',
    ];

    $paymentStatusLabels = [
        'pending'  => 'Pending',
        'paid'     => 'Paid',
        'failed'   => 'Failed',
        'refunded' => 'Refunded',
        'cancelled' => 'Cancelled',
    ];

    $paymentStatusColors = [
        'pending'   => '#F2A33A',
        'paid'      => '#2FB171',
        'failed'    => '#D22027',
        'refunded'  => '#3B9AE1',
        'cancelled' => '#D22027',
    ];

    $payment = $order->latestPayment;

    // Group the ordered dishes by menu category (Burgers, Pizzas, ...).
    // One query fetches the categories of every dish on the order.
    $itemDishes = \App\Models\MenuItem::with('category')
        ->whereIn('id', $order->items->map(fn ($i) => data_get($i, 'menu_item_id'))->filter()->unique()->all())
        ->get()
        ->keyBy('id');

    // Bundle/combo rows are saved with no menu_item_id but a deal_id.
    $itemGroups = $order->items->groupBy(function ($i) use ($itemDishes) {
        if (data_get($i, 'menu_item_id') === null && data_get($i, 'deal_id')) {
            return 'Combo & Bundle Deals';
        }

        return $itemDishes->get(data_get($i, 'menu_item_id'))?->category?->name ?: 'Other';
    });
@endphp

<div class="section section-margin jp-thanks">
    <div class="container">

        <div class="row">
            <div class="col-lg-8 mx-auto text-center mb-6">
                <div class="jp-check"><i class="fa fa-check"></i></div>
                <h1 class="mt-3">Thank you, {{ $order->first_name }}!</h1>
                <p class="text-muted mb-1">
                    Your order <strong class="order-no">{{ $order->order_number }}</strong> has been placed.
                </p>
                <p class="text-muted mb-0">{{ $lead }}</p>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8 mx-auto">

                @if ($order->is_pre_order && $order->pre_order_date)
                    <div class="mb-5 jp-sched">
                        <i class="fa fa-calendar"></i>
                        <div>
                            <p class="jp-sched-title">
                                {{ $isDining ? 'Table booked for' : 'Scheduled for' }}
                            </p>
                            <p>
                                {{ \Illuminate\Support\Carbon::parse($order->pre_order_date)->format('l, j F Y') }}
                                @if ($order->pre_order_time)
                                    at {{ \Illuminate\Support\Carbon::parse($order->pre_order_time)->format('g:i A') }}
                                @endif
                            </p>
                        </div>
                    </div>
                @endif

                <div class="table-responsive mb-6">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($itemGroups as $groupName => $groupItems)
                                <tr class="jp-cat-row">
                                    <td colspan="3">
                                        {{ $groupName }}
                                        <span class="jp-cat-count">({{ $groupItems->sum('quantity') }})</span>
                                    </td>
                                </tr>
                            @foreach ($groupItems as $item)
                                <tr>
                                    <td>
                                        {{ $item->name }}
                                        @if ($item->options)
                                            <br>
                                            <span class="small text-muted">
                                                {{ collect($item->options)->pluck('name')->join(', ') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>£{{ number_format($item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="row">

                    <div class="col-md-6 mb-4 mb-md-0">
                        <div class="jp-panel">
                        <h5>{{ $detailsHeading }}</h5>

                        <p class="mb-1">{{ $order->name }}</p>
                        <p class="mb-1">{{ $order->phone }}</p>
                        <p class="mb-1">{{ $order->email }}</p>

                        @if ($isDelivery)
                            <p class="mb-1 mt-3">
                                {{ $order->address }}@if ($order->apartment), {{ $order->apartment }}@endif
                            </p>
                            <p class="mb-1">
                                {{ $order->city }}@if ($order->postcode) {{ $order->postcode }}@endif
                            </p>

                            @if ($order->notes)
                                <p class="mb-1 mt-2 small text-muted fst-italic">
                                    Note: {{ $order->notes }}
                                </p>
                            @endif

                        @elseif ($isPickup)
                            <p class="mb-1 mt-3">
                                Collect from
                                <strong>{{ config('restaurant.pickup_address', 'our Nottingham location') }}</strong>
                            </p>

                        @else
                            <p class="mb-1 mt-3">
                                Dining in at
                                <strong>{{ config('restaurant.pickup_address', 'our Nottingham location') }}</strong>
                            </p>
                        @endif

                        @if ($payment)
                            <h5 class="mt-4">Payment</h5>
                            <p class="mb-0">
                                {{ $paymentMethodLabels[$payment->method] ?? ucfirst($payment->method) }}
                                <span
                                    class="jp-pay-badge"
                                    style="background:{{ $paymentStatusColors[$payment->status] ?? '#F2A33A' }}; color:{{ in_array($payment->status, ['failed', 'cancelled']) ? '#fff' : '#111315' }};"
                                >
                                    {{ $paymentStatusLabels[$payment->status] ?? ucfirst($payment->status) }}
                                </span>
                            </p>
                        @endif
                        </div>
                    </div>

                    <div class="col-md-6 text-md-end">
                        <div class="jp-panel">
                        <h5>Subtotal</h5>
                        <p class="mb-3" style="font-size: 18px;">
                            £{{ number_format($order->subtotal, 2) }}
                        </p>

                        @if ($isDelivery)
                            <h5>Delivery fee</h5>
                            <p class="mb-3" style="font-size: 18px;">
                                {{ $order->delivery_fee > 0
                                    ? '£' . number_format($order->delivery_fee, 2)
                                    : 'Free' }}
                            </p>
                        @endif

                        <h5>Total</h5>
                        <p class="jp-total">
                            £{{ number_format($order->total, 2) }}
                        </p>
                        </div>
                    </div>

                </div>

                <div class="text-center mt-6">
                    <a href="{{ route('storefront.home') }}" class="jp-btn">
                        Continue Shopping
                    </a>
                </div>

            </div>
        </div>

    </div>
</div>

@endsection