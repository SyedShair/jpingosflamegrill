<!--start sidebar-->
<aside class="sidebar-wrapper" data-simplebar="true">
  <div class="sidebar-header">
    <div class="logo-icon">
      <img src="{{ asset('assets/images/logo-icon.png') }}" class="logo-img" alt="">
    </div>
    <div class="logo-name flex-grow-1">
      <h5 class="mb-0">{{ config('app.name', 'Restaurant') }}</h5>
    </div>
    <div class="sidebar-close">
      <span class="material-icons-outlined">close</span>
    </div>
  </div>
  <div class="sidebar-nav">
    <ul class="metismenu" id="sidenav">

      <li>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">home</i></div>
          <div class="menu-title">Dashboard</div>
        </a>
      </li>

      <li class="menu-label">Orders</li>

      <li>
        <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.index') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">receipt_long</i></div>
          <div class="menu-title">Orders</div>
        </a>
      </li>
       <li>
        <a href="{{ route('orders.accept') }}" class="{{ request()->routeIs('orders.accept') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">notifications_active</i></div>
          <div class="menu-title">Accept Orders</div>
        </a>
      </li>
<li>
  <a href="{{ route('payments.index') }}" class="{{ request()->routeIs('payments.*') ? 'mm-active' : '' }}">
    <div class="parent-icon"><i class="material-icons-outlined">payments</i></div>
    <div class="menu-title">Payments</div>
  </a>
</li>
      <li>
        <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">groups</i></div>
          <div class="menu-title">Customers</div>
        </a>
      </li>
 
     

      {{-- NEW: visitor analytics --}}
      <li class="menu-label">Analytics</li>

      <li>
        <a href="{{ route('visitors.index') }}" class="{{ request()->routeIs('visitors.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">insights</i></div>
          <div class="menu-title">Visitors</div>
        </a>
      </li>

      <li class="menu-label">Menu Management</li>

      <li>
        <a href="{{ route('categories.index') }}" class="{{ request()->routeIs('categories.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">category</i></div>
          <div class="menu-title">Categories</div>
        </a>
      </li>

      <li>
        <a href="{{ route('category-media.index') }}" class="{{ request()->routeIs('category-media.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">perm_media</i></div>
          <div class="menu-title">Category Media</div>
        </a>
      </li>

      <li>
        <a href="{{ route('menu.index') }}" class="{{ request()->routeIs('menu.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">restaurant_menu</i></div>
          <div class="menu-title">Menu (Dishes)</div>
        </a>
      </li>

      <li>
        <a href="{{ route('deals.index') }}" class="{{ request()->routeIs('deals.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">local_offer</i></div>
          <div class="menu-title">Deals &amp; Offers</div>
        </a>
      </li>
      <li>
        <a href="{{ route('loyalty-coupons.index') }}" class="{{ request()->routeIs('loyalty-coupons.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">card_giftcard</i></div>
          <div class="menu-title">Reward Coupons</div>
        </a>
      </li>
      <li>
        <a href="{{ route('customer-points.index') }}" class="{{ request()->routeIs('customer-points.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">stars</i></div>
          <div class="menu-title">Customer Points</div>
        </a>
      </li>
      <li>
        <a href="{{ route('gift-point-rules.index') }}" class="{{ request()->routeIs('gift-point-rules.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">tune</i></div>
          <div class="menu-title">Points Rules</div>
        </a>
      </li>


      <li>
        <a href="{{ route('sliders.index') }}" class="{{ request()->routeIs('sliders.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">view_carousel</i></div>
          <div class="menu-title">Hero Slider</div>
        </a>
      </li>
<li>
  <a href="{{ route('contact-messages.index') }}" class="{{ request()->routeIs('contact-messages.*') ? 'mm-active' : '' }}">
    <div class="parent-icon"><i class="material-icons-outlined">mail</i></div>
    <div class="menu-title">Contact Messages</div>
  </a>
</li>
<li>
  <a href="{{ route('reservations.index') }}" class="{{ request()->routeIs('reservations.*') ? 'mm-active' : '' }}">
    <div class="parent-icon"><i class="material-icons-outlined">event</i></div>
    <div class="menu-title">Reservations</div>
  </a>
</li>
<li>
  <a href="{{ route('newsletter.subscribers') }}" class="{{ request()->routeIs('newsletter.subscribers') ? 'mm-active' : '' }}">
    <div class="parent-icon"><i class="material-icons-outlined">mail</i></div>
    <div class="menu-title">Newsletter Subscribers</div>
  </a>
</li>

      <li>
        <a href="{{ route('admin.delivery-settings.edit') }}" class="{{ request()->routeIs('admin.delivery-settings.edit') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">local_shipping</i></div>
          <div class="menu-title">Delivery Settings</div>
        </a>
      </li>

      <li class="menu-label">Settings</li>

      <li>
        <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'mm-active' : '' }}">
          <div class="parent-icon"><i class="material-icons-outlined">settings</i></div>
          <div class="menu-title">Settings</div>
        </a>
      </li>

    </ul>
  </div>
</aside>
<!--end sidebar-->