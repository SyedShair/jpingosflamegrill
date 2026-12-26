{{--
  Usage: @include('storefront.partials.add-to-cart-button', ['item' => $dish])

  On menu cards the button opens a "choose your options" pop-up (sauces, sides,
  extras, quantity, live price) and then adds to the cart. Dishes with no
  options are added straight away.

  On the dish page (when 'optionsContainer' is passed) it renders the normal
  Add To Cart button that your existing page script already handles, because
  the options are already on that page.

  Optional: 'optionsContainer', 'quantityInput', 'deal' => $deal, 'label' => '...'
  Styles and script are included once per page, so no other files are needed.
--}}
@if (!empty($optionsContainer))
    <button
        type="button"
        class="btn btn-outline-dark btn-hover-primary js-add-to-cart jp-cart-btn"
        data-menu-item-id="{{ $item->id }}"
        data-options-container="{{ $optionsContainer }}"
        @if (!empty($quantityInput)) data-quantity-input="{{ $quantityInput }}" @endif
        @if (!empty($deal)) data-deal-id="{{ $deal->id }}" @endif
    >
        <i class="fa fa-shopping-cart me-2"></i>
        <span class="jp-cart-label">{{ $label ?? 'Add To Cart' }}</span>
    </button>
@else
    @once
        @include('storefront.partials.options-modal-assets')
    @endonce
    <button
        type="button"
        class="jp-view-btn jp-opt-open"
        data-options-url="{{ route('storefront.dish.options', $item->slug) }}"
        data-menu-item-id="{{ $item->id }}"
        @if (!empty($deal)) data-deal-id="{{ $deal->id }}" @endif
        aria-haspopup="dialog"
        aria-label="Choose options and add {{ $item->name }} to cart"
    >
        <i class="fa fa-shopping-cart" aria-hidden="true"></i>
        <span class="jp-cart-label">{{ $label ?? 'Add To Cart' }}</span>
    </button>
@endif
