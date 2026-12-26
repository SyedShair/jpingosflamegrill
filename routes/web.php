<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\MenuItemImageController;
use App\Livewire\Categories\Manager as CategoryManager;
use App\Livewire\Deals\Manager as DealManager;
use App\Livewire\Orders\Manager as OrderManager;
use App\Livewire\Orders\AcceptQueue as OrderAcceptQueue;
use App\Livewire\Visitors\Dashboard as VisitorsDashboard;   // NEW

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SliderController;
use App\Http\Controllers\DeliverySettingController;

use App\Http\Controllers\DeliveryCheckController;
use App\Livewire\CategoryMedia\Manager as CategoryMediaManager;
use App\Livewire\Settings\Manager as SettingsManager;
use App\Livewire\Admin\NewsletterSubscribers;
use App\Livewire\Admin\LoyaltyCoupons;
use App\Http\Controllers\Storefront\MenuController;
use App\Http\Controllers\Storefront\DealController;
use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\DishOptionsController;
use App\Http\Controllers\Storefront\DishController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\Auth\RegisteredCustomerController;
use App\Http\Controllers\Storefront\Auth\AuthenticatedCustomerController;
use App\Http\Controllers\Storefront\Auth\EmailVerificationController;
use App\Http\Controllers\Storefront\Auth\ForgotPasswordController;
use App\Http\Controllers\Storefront\Auth\ResetPasswordController;
use App\Http\Controllers\Storefront\OrderController;
use App\Http\Controllers\Storefront\CustomerAccountController;
use App\Http\Controllers\Storefront\TrackOrderController;
use App\Http\Controllers\OrderPrintController;
use App\Http\Controllers\Storefront\ContactController;
use App\Http\Controllers\Storefront\NewsletterController;
use App\Http\Controllers\Storefront\CouponController;
use App\Livewire\ContactMessages\Manager as ContactMessagesManager;
use App\Http\Controllers\PendingOrdersController;
use App\Livewire\Reservations\Manager as ReservationManager;
use App\Livewire\Reservations\Settings as ReservationSettings;
use App\Http\Controllers\Storefront\CardPaymentController;
use App\Http\Controllers\DojoWebhookController;
use App\Http\Controllers\Storefront\LegalPageController;
use App\Http\Controllers\Storefront\GiftPointsController;


Route::get('/terms-and-conditions', [LegalPageController::class, 'show'])->defaults('page', 'terms')->name('legal.terms');
Route::get('/privacy-policy',       [LegalPageController::class, 'show'])->defaults('page', 'privacy')->name('legal.privacy');
Route::get('/refund-policy',        [LegalPageController::class, 'show'])->defaults('page', 'refund')->name('legal.refund');

Route::view('/book-a-table', 'storefront.book-a-table')->name('storefront.booking');

Route::view('/track-reservation', 'storefront.track-reservation')->name('storefront.reservation.track');

/*
// ---- PUBLIC (outside the auth group): customers book here ----


|--------------------------------------------------------------------------
| Storefront — TRACKED pages (real page views only)
|--------------------------------------------------------------------------
| 'track.visit' logs one row per GET page view. Only public storefront pages
| live in this group. Never put admin routes, AJAX endpoints (quickview,
| delivery-check) or signed verify/reset links in here.

*/

use App\Http\Controllers\PrintAgentController;

     Route::prefix('print-agent')
         ->withoutMiddleware([
             \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
             \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
             \App\Http\Middleware\VerifyCsrfToken::class,
         ])
         ->group(function () {
             Route::get('next', [PrintAgentController::class, 'next']);
             Route::post('{job}/done', [PrintAgentController::class, 'done']);
         });

Route::middleware(['track.visit', \App\Http\Middleware\LogStorefrontSearch::class])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('storefront.home');

    Route::get('/menu', [MenuController::class, 'index'])->name('storefront.menu.index');
    // Was declared twice (same controller, same name) — duplicate names break `php artisan route:cache`.
    Route::get('/menu/{category:slug}', [CategoryController::class, 'show'])->name('storefront.category');
    Route::get('/dish/{menuItem:slug}', [DishController::class, 'show'])->name('storefront.dish');
    Route::get('/deals', [DealController::class, 'index'])->name('storefront.deals.index');

    Route::get('/search', [MenuController::class, 'search'])->name('storefront.search');
    Route::get('/cart', [CartController::class, 'index'])->name('storefront.cart');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('storefront.checkout');
    Route::get('/order/{order}/confirmation', [OrderController::class, 'confirmation'])->name('storefront.order.confirmation');
    Route::get('/track-order', [TrackOrderController::class, 'index'])->name('storefront.track-order');
});


/*
|--------------------------------------------------------------------------
| Storefront — NOT tracked (background / AJAX / write endpoints)
|--------------------------------------------------------------------------
*/
Route::get('/dish/{menuItem:slug}/quickview', [HomeController::class, 'quickview'])
    ->name('storefront.dish.quickview');
Route::get('/dish/{menuItem:slug}/options', [DishOptionsController::class, 'show'])
    ->name('storefront.dish.options');
Route::get('/deals/{deal}/quickview', [DealController::class, 'quickview'])
    ->name('storefront.deals.quickview');

//// Add To Cart
Route::post('/cart/add', [CartController::class, 'store'])->name('storefront.cart.add');
Route::patch('/cart/{rowId}', [CartController::class, 'update'])->name('storefront.cart.update');
Route::delete('/cart/{rowId}', [CartController::class, 'destroy'])->name('storefront.cart.remove');
Route::post('/cart/bundle', [CartController::class, 'storeBundle'])->name('storefront.cart.store-bundle');

Route::post('/checkout', [OrderController::class, 'store'])->name('storefront.checkout.store');

// Dojo card payments
Route::post('/checkout/card/confirm', [CardPaymentController::class, 'confirm'])->name('storefront.checkout.card.confirm');
Route::post('/checkout/card/cancel',  [CardPaymentController::class, 'cancel'])->name('storefront.checkout.card.cancel');
Route::post('/webhooks/dojo', DojoWebhookController::class)->name('dojo.webhook');
// Checkout "Apply" button for reward codes. Throttled: codes are random, but
// there is no reason to let anyone hammer the endpoint.
Route::post('/checkout/coupon', [CouponController::class, 'check'])
    ->middleware('throttle:10,1')
    ->name('storefront.coupon.check');

Route::get('/delivery-check', [DeliveryCheckController::class, 'show'])->name('delivery-check.show');
Route::post('/delivery-check', [DeliveryCheckController::class, 'check'])->name('delivery-check.check');

Route::post('/track-order', [TrackOrderController::class, 'lookup'])->name('storefront.track-order.lookup');

// Precise-location endpoint for the optional Google reverse-geocoding step (POST, not a page view)
Route::post('/visitor/location', [\App\Http\Controllers\Storefront\VisitorLocationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('storefront.visitor.location');

Route::get('/contact', [ContactController::class, 'index'])->name('storefront.contact');
Route::post('/contact', [ContactController::class, 'store'])->name('storefront.contact.store');

// Footer newsletter signup. Throttled per IP: 5 attempts a minute.
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->middleware('throttle:5,1')
    ->name('storefront.newsletter.subscribe');

/*
|--------------------------------------------------------------------------
| Customer account (not tracked — private pages and signed links)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:customer')->group(function () {
    Route::get('/account/verify-notice', [EmailVerificationController::class, 'notice'])->name('storefront.verification.notice');
    Route::get('/account', [CustomerAccountController::class, 'index'])->name('storefront.account');
    Route::post('/account/details', [CustomerAccountController::class, 'updateDetails'])->name('storefront.account.update-details');
    Route::post('/account/password', [CustomerAccountController::class, 'updatePassword'])->name('storefront.account.update-password');
    Route::post('/account/address', [CustomerAccountController::class, 'updateAddress'])->name('storefront.account.update-address');

    // Points -> gift vouchers
    Route::get('/account/gift-points', [GiftPointsController::class, 'show'])->name('storefront.gift-points');
    Route::post('/account/gift-points/redeem', [GiftPointsController::class, 'redeem'])->middleware('throttle:10,1')->name('storefront.gift-points.redeem');
});

Route::get('/account/verify/{customer}', [EmailVerificationController::class, 'verify'])
    ->middleware('signed')
    ->name('storefront.verification.verify');

Route::post('/account/verify/resend', [EmailVerificationController::class, 'resend'])->name('storefront.verification.resend');

Route::middleware('guest:customer')->group(function () {
    Route::get('/account/forgot-password', [ForgotPasswordController::class, 'create'])->name('storefront.password.request');
    Route::post('/account/forgot-password', [ForgotPasswordController::class, 'send'])->name('storefront.password.send');

    Route::get('/account/reset-password/{customer}', [ResetPasswordController::class, 'create'])
        ->middleware('signed')
        ->name('storefront.password.reset.form');
    Route::post('/account/reset-password/{customer}', [ResetPasswordController::class, 'update'])->name('storefront.password.reset.update');

    Route::get('/account/register', [RegisteredCustomerController::class, 'create'])->name('storefront.register');
    Route::post('/account/register', [RegisteredCustomerController::class, 'store']);
    Route::get('/account/login', [AuthenticatedCustomerController::class, 'create'])->name('storefront.login');
    Route::post('/account/login', [AuthenticatedCustomerController::class, 'store']);
});

Route::middleware('auth:customer')->group(function () {
    Route::get('/account/logout', [AuthenticatedCustomerController::class, 'destroy'])->name('storefront.logout');
});


/*
|--------------------------------------------------------------------------
| Admin (never tracked)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->group(function () {

    // --- Guest-only routes ---
    Route::middleware('guest')->group(function () {
        Route::get('/login', [LoginController::class, 'create'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    });

    // --- Authenticated routes ---
    Route::middleware('auth')->group(function () {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Table reservations (customer names + phone numbers: login required)
        Route::get('/reservations', ReservationManager::class)->name('reservations.index');
        Route::get('/reservations/settings', ReservationSettings::class)->name('reservations.settings');

        // NEW — visitors analytics (country / city / area)
        Route::get('/visitors', VisitorsDashboard::class)->name('visitors.index');

        Route::get('/categories', CategoryManager::class)->name('categories.index');
        Route::get('/deals', DealManager::class)->name('deals.index');

        Route::get('/category-media', CategoryMediaManager::class)->name('category-media.index');

        // FIX: force the resource route's wildcard to be {menuItem} instead of
        // the default {menu}, matching every controller method's type-hinted
        // `MenuItem $menuItem` parameter. Without this, implicit route-model
        // binding silently fails and hands the controller an empty, unsaved
        // MenuItem instead of fetching the real one from the database.
        Route::resource('menu', MenuItemController::class)
            ->parameters(['menu' => 'menuItem']);

        Route::patch('menu/{menuItem}/toggle-availability', [MenuItemController::class, 'toggleAvailability'])
            ->name('menu.toggle-availability');
        Route::patch('menu/{menuItem}/toggle-featured', [MenuItemController::class, 'toggleFeatured'])
            ->name('menu.toggle-featured');

        Route::prefix('menu/images')->name('menu.images.')->group(function () {
            Route::post('temp/{draftToken}', [MenuItemImageController::class, 'storeTemp'])->name('temp.store');
            Route::delete('temp/{draftToken}/{filename}', [MenuItemImageController::class, 'destroyTemp'])->name('temp.destroy');
            Route::delete('{image}', [MenuItemImageController::class, 'destroy'])->name('destroy');
            Route::patch('{image}/primary', [MenuItemImageController::class, 'makePrimary'])->name('primary');
        });

        // Pending-orders poll (admin only — URL is /admin/pending-orders/poll)
        Route::get('/pending-orders/poll', [PendingOrdersController::class, 'poll'])->name('admin.pending-orders.poll');

        Route::post('menu/{menuItem}/images', [MenuItemImageController::class, 'store'])->name('menu.images.store');
        Route::post('menu/{menuItem}/images/reorder', [MenuItemImageController::class, 'reorder'])->name('menu.images.reorder');

        // Delivery setting
        Route::get('/delivery-settings', [DeliverySettingController::class, 'edit'])->name('admin.delivery-settings.edit');
        Route::put('/delivery-settings', [DeliverySettingController::class, 'update'])->name('admin.delivery-settings.update');

        Route::get('/settings', SettingsManager::class)->name('settings.edit');

        // Orders
        Route::get('/orders', OrderManager::class)->name('orders.index');
        Route::get('/orders/accept', OrderAcceptQueue::class)->name('orders.accept');
        Route::get('/orders/{order:id}/print', [OrderPrintController::class, 'show'])->name('orders.print');
Route::post('/admin/orders/{order:id}/print-escpos', [OrderPrintController::class, 'escpos'])
    ->name('orders.print.escpos');
        Route::get('/payments', \App\Livewire\Payments\Index::class)->name('payments.index');   // ADD

        // Slider section
        Route::resource('sliders', SliderController::class)->except(['show']);
        Route::patch('sliders/{slider}/toggle-active', [SliderController::class, 'toggleActive'])->name('sliders.toggle-active');
        Route::post('sliders/reorder', [SliderController::class, 'reorder'])->name('sliders.reorder');

        // Contact form messages (customer names, emails, message text)
        Route::get('/contact-messages', ContactMessagesManager::class)->name('contact-messages.index');

        // Newsletter subscribers
        Route::get('/newsletter/subscribers', NewsletterSubscribers::class)->name('newsletter.subscribers');

        // Loyalty reward coupons
        Route::get('/loyalty-coupons', LoyaltyCoupons::class)->name('loyalty-coupons.index');
    });
});





// ---------------------------------------------------------------
// PASTE INTO routes/web.php  (TEMPORARY — remove after testing)
// Open:  http://localhost:8000/escpos-test
// Only runs when APP_ENV=local.
//
// Before this works:
//   1. composer require mike42/escpos-php
//   2. Windows > Printers & scanners > your Star printer >
//      Printer properties > Sharing > tick "Share this printer"
//      and give it a share name with NO spaces, e.g.  StarTSP
//   3. Put that exact share name in $printerShare below.
// ---------------------------------------------------------------

use Mike42\Escpos\CapabilityProfile;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

if (app()->environment('local')) {
    Route::get('/escpos-test', function () {
        $printerShare = 'StarTSP';   // <-- your printer's Windows share name

        try {
            // "simple" profile = basic code pages only. The "default" profile loads many
            // Asian code pages that trigger a PHP "Ambiguous encoding" warning, which
            // Laravel turns into an error.
            $profile   = CapabilityProfile::load('simple');
            $connector = new WindowsPrintConnector($printerShare);
            $printer   = new Printer($connector, $profile);

            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setEmphasis(true);
            $printer->text(config('app.name', 'Madras Cafe') . "\n");
            $printer->setEmphasis(false);
            $printer->text("PRINTER TEST\n");
            $printer->text(now()->format('d/m/Y H:i:s') . "\n");
            $printer->text(str_repeat('-', 42) . "\n");

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            // Always pass normal UTF-8 text (including £) — the library converts it
            // to the printer's code page itself. Never use chr(156) or raw bytes.
            $printer->text(str_pad('1 x Masala Dosa', 36) . "£6.50\n");
            $printer->text(str_pad('2 x Garlic Naan', 36) . "£5.00\n");
            $printer->text(str_repeat('-', 42) . "\n");

            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setEmphasis(true);
            $printer->text("TEST PRINT OK\n");
            $printer->setEmphasis(false);

            $printer->feed(3);
            $printer->cut();
            $printer->close();

            return 'Sent to printer "' . $printerShare . '".';
        } catch (\Throwable $e) {
            return response('Print failed: ' . $e->getMessage(), 500);
        }
    });
}