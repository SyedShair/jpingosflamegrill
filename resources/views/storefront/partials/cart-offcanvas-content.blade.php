@php
    // Group the cart by menu category (Burgers, Pizzas, ...), so each dish
    // sits under its own category heading. Combo/bundle rows go in one "Deals"
    // group. One query loads the categories of every dish in the cart.
    $cartItems = collect($cartItems ?? []);

    $cartGroupName = function ($ci) {
        if ($ci->is_bundle ?? false) {
            return 'Combo & Bundle Deals';
        }
        $dish = $ci->menuItem;
        return ($dish instanceof \Illuminate\Database\Eloquent\Model ? $dish->category?->name : null) ?: 'Other';
    };

    $cartDishes = $cartItems->reject(fn ($ci) => $ci->is_bundle ?? false)
        ->pluck('menuItem')
        ->filter(fn ($dish) => $dish instanceof \Illuminate\Database\Eloquent\Model)
        ->all();

    if ($cartDishes) {
        \Illuminate\Database\Eloquent\Collection::make($cartDishes)->loadMissing('category');
    }

    $cartGroups = $cartItems->groupBy($cartGroupName);
@endphp

<h2 class="offcanvas-cart-title mb-10">Your Order</h2>

@forelse ($cartGroups as $categoryName => $groupItems)
    <div class="cart-category-group mb-5">
        <h4 class="cart-category-title"
            style="font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;margin:0 0 12px;padding:0 0 6px 10px;border-left:3px solid #D22027;border-bottom:1px solid rgba(128,128,128,.25);">
            {{ $categoryName }}
            <span style="font-weight:400;opacity:.65;">({{ $groupItems->sum('quantity') }})</span>
        </h4>

        @foreach ($groupItems as $cartItem)
            <div class="cart-product-wrapper mb-6">
                <div class="single-cart-product">
                    <div class="cart-product-thumb">
                        <a href="{{ route('storefront.dish', $cartItem->menuItem->slug) }}">
                            <img src="{{ $cartItem->menuItem->image_url }}" alt="{{ $cartItem->menuItem->name }}">
                        </a>
                    </div>
                    <div class="cart-product-content">
                        <h3 class="title">
                            <a href="{{ route('storefront.dish', $cartItem->menuItem->slug) }}" class="capitalized" style="text-transform: capitalize;">{{ $cartItem->menuItem->name }}</a>
                        </h3>
                        @if ($cartItem->options->isNotEmpty())
                            <p class="mb-1 small text-muted">
                                {{ $cartItem->options->pluck('name')->implode(', ') }}
                            </p>
                        @endif
                        <span class="price">
                            <span class="new">£{{ number_format($cartItem->line_total, 2) }}</span>
                        </span>
                        <span class="d-block small text-muted">Qty: {{ $cartItem->quantity }}</span>
                    </div>
                </div>

                <div class="cart-product-remove">
                    <a href="javascript:void(0)" class="js-cart-remove" data-row-id="{{ $cartItem->row_id }}"><i class="fa fa-trash"></i></a>
                </div>
            </div>
        @endforeach
    </div>
@empty
    <p class="text-muted">Your order is empty. Browse the menu and add a dish to get started.</p>
@endforelse

@if ($cartItems->isNotEmpty())
    <div class="cart-product-total">
        <span class="value">Subtotal</span>
        <span class="price">£{{ number_format($cartSubtotal ?? 0, 2) }}</span>
    </div>

    <div class="cart-product-btn mt-4">
        <a href="{{ route('storefront.cart') }}" class="btn btn-dark btn-hover-primary rounded-0 w-100">View Order</a>
        <a href="{{ route('storefront.checkout') }}" class="btn btn-dark btn-hover-primary rounded-0 w-100 mt-4">Checkout</a>
    </div>
@endif