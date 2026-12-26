@php
    // Cart drawer content (also returned as JSON "html" by CartController after every add/update/remove).
    // NOTE: keep <h2 class="offcanvas-cart-title"> as a top-level element - the add-to-cart pop-up finds the drawer by it.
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

    // option value id => option group name (Sauces, Sides, ...), one query for the whole cart
    $optGroupOf = [];
    try {
        $allOptIds = $cartItems->flatMap(fn ($ci) => collect($ci->options ?? [])->pluck('id'))->unique()->values()->all();
        if ($allOptIds) {
            \App\Models\OptionGroup::whereHas('values', fn ($q) => $q->whereIn('id', $allOptIds))
                ->with(['values' => fn ($q) => $q->whereIn('id', $allOptIds)])
                ->get()
                ->each(function ($g) use (&$optGroupOf) {
                    foreach ($g->values as $v) {
                        $optGroupOf[$v->id] = $g->name;
                    }
                });
        }
    } catch (\Throwable $e) {
        $optGroupOf = [];
    }

    $cartGroups = $cartItems->groupBy($cartGroupName);
    $cartQtyTotal = (int) $cartItems->sum('quantity');
@endphp

<style>
    /* Scoped with .jpc-* and !important on the properties the site theme likes to override (centering, black headings, black icons). */
    .jpc-count { display: block !important; margin: -4px 0 18px !important; font-size: 14px !important; color: #b9c1c6 !important; text-align: left !important; }
    .jpc-cat { display: block !important; margin: 0 0 22px !important; text-align: left !important; }
    .jpc-cat-title { display: flex !important; align-items: center !important; justify-content: space-between !important; gap: 10px !important; margin: 0 0 14px !important; padding: 2px 0 8px 12px !important;
                     border-left: 4px solid #D22027 !important; border-bottom: 1px solid rgba(255, 255, 255, .14) !important; background: none !important;
                     font-size: 14px !important; font-weight: 800 !important; letter-spacing: .1em !important; text-transform: uppercase !important; text-align: left !important; color: #fff !important; }
    .jpc-cat-title span { padding: 3px 11px !important; border-radius: 99px !important; background: #D22027 !important; color: #fff !important; font-size: 12.5px !important; letter-spacing: 0 !important; }

    .jpc-item { position: relative !important; display: flex !important; align-items: flex-start !important; gap: 16px !important; width: auto !important; margin: 0 0 16px !important; padding: 16px !important;
                text-align: left !important; border: 1px solid rgba(255, 255, 255, .16) !important; border-left: 4px solid #f6a229 !important; border-radius: 14px !important;
                background: linear-gradient(160deg, #2c3338, #23282b) !important; box-shadow: 0 8px 22px rgba(0, 0, 0, .35) !important; }
    .jpc-thumb { flex: 0 0 84px !important; width: 84px !important; height: 84px !important; margin: 0 !important; border-radius: 12px !important; overflow: hidden !important; background: #3a4348 !important; display: block !important; box-shadow: 0 4px 12px rgba(0, 0, 0, .4) !important; }
    .jpc-thumb img { width: 100% !important; height: 100% !important; max-width: none !important; object-fit: cover !important; display: block !important; border: 0 !important; margin: 0 !important; }
    .jpc-body { flex: 1 1 auto !important; min-width: 0 !important; margin: 0 !important; padding: 0 !important; text-align: left !important; }
    .jpc-name { margin: 0 0 10px !important; padding: 0 78px 0 0 !important; font-size: 18px !important; line-height: 1.25 !important; font-weight: 800 !important; text-align: left !important; }
    .jpc-name a { color: #fff !important; text-transform: capitalize !important; text-decoration: none !important; }
    .jpc-name a:hover { color: #f6a229 !important; }

    .jpc-opts { display: block !important; margin: 0 0 6px !important; padding: 0 !important; list-style: none !important; }
    .jpc-opts li { display: block !important; margin: 0 0 12px !important; padding: 0 !important; text-align: left !important; list-style: none !important; }
    .jpc-opts b { display: flex !important; align-items: center !important; gap: 7px !important; margin: 0 0 6px !important; font-size: 12px !important; font-weight: 800 !important; letter-spacing: .09em !important; text-transform: uppercase !important; color: #f6a229 !important; text-align: left !important; }
    .jpc-opts b::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: #D22027; }
    .jpc-chips { display: flex !important; flex-wrap: wrap !important; gap: 6px !important; }
    .jpc-chip { padding: 6px 13px !important; border-radius: 99px !important; background: rgba(255, 255, 255, .12) !important; border: 1px solid rgba(255, 255, 255, .22) !important; font-size: 14px !important; font-weight: 600 !important; line-height: 1.3 !important; color: #fff !important; text-transform: capitalize !important; }
    .jpc-rows { display: block !important; margin-top: 6px !important; border-radius: 10px !important; background: rgba(0, 0, 0, .22) !important; padding: 2px 12px !important; }
    .jpc-row { display: flex !important; align-items: center !important; gap: 10px !important; padding: 8px 0 !important; border-bottom: 1px dashed rgba(255, 255, 255, .18) !important; font-size: 14.5px !important; line-height: 1.3 !important; color: #fff !important; text-align: left !important; }
    .jpc-row:last-child { border-bottom: 0 !important; }
    .jpc-row .jpc-n { flex: 1 1 auto !important; min-width: 0 !important; font-weight: 600 !important; text-transform: capitalize !important; text-align: left !important; }
    .jpc-row .jpc-p { flex: 0 0 auto !important; padding: 2px 10px !important; border-radius: 99px !important; background: rgba(246, 162, 41, .18) !important; font-size: 14px !important; font-weight: 800 !important; color: #ffb74a !important; }

    .jpc-line { display: flex !important; align-items: center !important; justify-content: space-between !important; gap: 10px !important; margin-top: 12px !important; padding-top: 12px !important; border-top: 1px solid rgba(255, 255, 255, .16) !important; }
    .jpc-qty { padding: 4px 12px !important; border-radius: 8px !important; background: rgba(255, 255, 255, .1) !important; font-size: 13.5px !important; font-weight: 600 !important; color: #e8e2d8 !important; }
    .jpc-price { font-size: 21px !important; font-weight: 800 !important; color: #ffb74a !important; }

    .jpc-edit, .jpc-del { position: absolute !important; top: 12px !important; width: 36px !important; height: 36px !important; padding: 0 !important; place-items: center !important; border-radius: 50% !important; text-decoration: none !important; font-size: 15px !important; transition: transform .15s, background .15s !important; border: 0 !important; }
    .jpc-del { right: 12px !important; display: grid !important; background: rgba(210, 32, 39, .22) !important; color: #ff7378 !important; }
    .jpc-del:hover { background: #D22027 !important; color: #fff !important; transform: scale(1.08) !important; }
    .jpc-edit { right: 54px !important; display: none !important; background: rgba(246, 162, 41, .2) !important; color: #ffb74a !important; }
    .jpo-ready .jpc-edit { display: grid !important; }
    .jpc-edit:hover { background: #f6a229 !important; color: #1d2124 !important; transform: scale(1.08) !important; }
    .jpc-edit i, .jpc-del i { color: inherit !important; font-size: 15px !important; line-height: 1 !important; }

    .jpc-total { margin: 4px 0 0 !important; padding: 18px 18px 16px !important; border: 1px solid rgba(255, 255, 255, .16) !important; border-radius: 14px !important; background: #2a3034 !important; text-align: left !important; }
    .jpc-total-row { display: flex !important; align-items: center !important; justify-content: space-between !important; }
    .jpc-total-row .jpc-l { font-size: 17px !important; font-weight: 700 !important; color: #fff !important; }
    .jpc-total-row .jpc-v { font-size: 28px !important; font-weight: 800 !important; color: #ffb74a !important; }
    .jpc-total small { display: block !important; margin-top: 6px !important; font-size: 12.5px !important; color: #b9c1c6 !important; }
    .jpc-btns { display: grid !important; gap: 12px !important; margin-top: 16px !important; }
    .jpc-btns a { display: block !important; width: auto !important; padding: 16px !important; border-radius: 12px !important; text-align: center !important; font-size: 16px !important; font-weight: 800 !important; letter-spacing: .05em !important; text-transform: uppercase !important; text-decoration: none !important; transition: background .2s, transform .15s !important; }
    .jpc-btns .jpc-view { background: #3a4348 !important; color: #fff !important; }
    .jpc-btns .jpc-view:hover { background: #4a5359 !important; }
    .jpc-btns .jpc-go { background: #D22027 !important; color: #fff !important; box-shadow: 0 8px 20px rgba(210, 32, 39, .4) !important; }
    .jpc-btns .jpc-go:hover { background: #B01A20 !important; transform: translateY(-1px) !important; }
    .jpc-empty { padding: 40px 10px !important; text-align: center !important; font-size: 15px !important; color: #b9c1c6 !important; }
    .jpc-empty i { display: block !important; margin-bottom: 12px !important; font-size: 40px !important; color: #5a666d !important; }
    @media (max-width: 420px) { .jpc-thumb { flex-basis: 66px !important; width: 66px !important; height: 66px !important; } .jpc-item { gap: 12px !important; padding: 14px 12px !important; } .jpc-name { font-size: 16.5px !important; } }
</style>

<h2 class="offcanvas-cart-title mb-10">Your Order</h2>
@if ($cartQtyTotal > 0)
    <span class="jpc-count">{{ $cartQtyTotal }} {{ $cartQtyTotal === 1 ? 'item' : 'items' }} in your order</span>
@endif

@forelse ($cartGroups as $categoryName => $groupItems)
    <section class="jpc-cat">
        <h4 class="jpc-cat-title">{{ $categoryName }} <span>{{ $groupItems->sum('quantity') }}</span></h4>

        @foreach ($groupItems as $cartItem)
            @php
                // Group the chosen extras under their option group, with any extra price.
                $optLines = [];
                foreach (collect($cartItem->options ?? []) as $opt) {
                    $optLines[$optGroupOf[$opt->id] ?? 'Extras'][] = $opt;
                }
            @endphp
            <article class="jpc-item">
                <a class="jpc-thumb" href="{{ route('storefront.dish', $cartItem->menuItem->slug) }}">
                    <img src="{{ $cartItem->menuItem->image_url }}" alt="{{ $cartItem->menuItem->name }}" loading="lazy">
                </a>
                <div class="jpc-body">
                    <h3 class="jpc-name"><a href="{{ route('storefront.dish', $cartItem->menuItem->slug) }}">{{ $cartItem->menuItem->name }}</a></h3>

                    @if (count($optLines))
                        <ul class="jpc-opts">
                            @foreach ($optLines as $groupName => $opts)
                                <li>
                                    <b>{{ $groupName }}</b>
                                    @php
                                        $freeOpts   = collect($opts)->filter(fn ($o) => (float) $o->price_delta <= 0);
                                        $pricedOpts = collect($opts)->filter(fn ($o) => (float) $o->price_delta > 0);
                                    @endphp
                                    @if ($freeOpts->isNotEmpty())
                                        <span class="jpc-chips">
                                            @foreach ($freeOpts as $opt)
                                                <span class="jpc-chip">{{ $opt->name }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                    @if ($pricedOpts->isNotEmpty())
                                        <span class="jpc-rows">
                                            @foreach ($pricedOpts as $opt)
                                                <span class="jpc-row"><span class="jpc-n">{{ $opt->name }}</span><span class="jpc-p">£{{ number_format($opt->price_delta, 2) }}</span></span>
                                            @endforeach
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="jpc-line">
                        <span class="jpc-qty">Qty {{ $cartItem->quantity }} &times; £{{ number_format($cartItem->unit_price, 2) }}</span>
                        <span class="jpc-price">£{{ number_format($cartItem->line_total, 2) }}</span>
                    </div>
                </div>
                @if (! ($cartItem->is_bundle ?? false) && $cartItem->menuItem->optionGroups->isNotEmpty())
                    <a href="javascript:void(0)" class="jpc-edit"
                       data-row-id="{{ $cartItem->row_id }}"
                       data-options-url="{{ route('storefront.dish.options', $cartItem->menuItem->slug) }}"
                       @if ($cartItem->deal_id ?? null) data-deal-id="{{ $cartItem->deal_id }}" @endif
                       data-qty="{{ $cartItem->quantity }}"
                       data-opts="{{ collect($cartItem->options ?? [])->pluck('id')->implode(',') }}"
                       aria-label="Edit options for {{ $cartItem->menuItem->name }}" title="Edit options"><i class="fa fa-pencil"></i></a>
                @endif
                <a href="javascript:void(0)" class="jpc-del js-cart-remove" data-row-id="{{ $cartItem->row_id }}" aria-label="Remove {{ $cartItem->menuItem->name }}" title="Remove"><i class="fa fa-trash"></i></a>
            </article>
        @endforeach
    </section>
@empty
    <div class="jpc-empty">
        <i class="fa fa-shopping-basket" aria-hidden="true"></i>
        Your order is empty.<br>Browse the menu and add a dish to get started.
    </div>
@endforelse

@if ($cartItems->isNotEmpty())
    <div class="jpc-total">
        <div class="jpc-total-row"><span class="jpc-l">Subtotal</span><span class="jpc-v">£{{ number_format($cartSubtotal ?? 0, 2) }}</span></div>
        <small>Delivery and any discounts are worked out at checkout.</small>
    </div>
    <div class="jpc-btns">
        <a href="{{ route('storefront.checkout') }}" class="jpc-go">Checkout</a>
        <a href="{{ route('storefront.cart') }}" class="jpc-view">View Order</a>
    </div>
@endif
