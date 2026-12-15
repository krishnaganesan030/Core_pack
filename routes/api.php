<?php

use App\Http\Controllers\Api\AdminApiAuthController;
use App\Http\Controllers\Api\AdminContentApiController;
use App\Http\Controllers\Api\CatalogApiController;
use App\Http\Controllers\Api\CustomerApiAuthController;
use App\Http\Controllers\Api\CustomerCommerceApiController;
use App\Http\Controllers\Api\PincodeApiController;
use App\Http\Controllers\Api\SiteApiController;
use App\Http\Middleware\AuthenticateAdminApiToken;
use App\Http\Middleware\AuthenticateCustomerApiToken;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

$adminStatefulSession = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
];

Route::post('/admin/auth/login', [AdminApiAuthController::class, 'login'])
    ->middleware([...$adminStatefulSession, app()->environment('testing') ? 'throttle:100,1' : 'throttle:8,1'])
    ->name('api.admin.auth.login');

Route::prefix('auth')->name('api.customer.auth.')->group(function (): void {
    Route::post('/signup', [CustomerApiAuthController::class, 'signup'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:5,1')->name('signup');
    Route::post('/signin', [CustomerApiAuthController::class, 'signin'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:8,1')->name('signin');
    Route::get('/verify-email/{user}/{hash}', [CustomerApiAuthController::class, 'verifyEmail'])
        ->name('verify-email');
    Route::post('/verify-email', [CustomerApiAuthController::class, 'verifyOtp'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:5,1')->name('verify-email.post');
    Route::post('/verify-otp', [CustomerApiAuthController::class, 'verifyOtp'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:5,1')->name('verify-otp');
    Route::post('/resend-verification', [CustomerApiAuthController::class, 'resendVerification'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:3,1')->name('resend-verification');
    Route::post('/forgot-password', [CustomerApiAuthController::class, 'forgotPassword'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:3,1')->name('forgot-password');
    Route::post('/resend-otp', [CustomerApiAuthController::class, 'resendOtp'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:3,1')->name('resend-otp');
    Route::post('/otp-verify', [CustomerApiAuthController::class, 'verifyOtp'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:5,1')->name('otp-verify');
    Route::post('/reset-password', [CustomerApiAuthController::class, 'resetPassword'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:5,1')->name('reset-password');
});

Route::middleware(AuthenticateCustomerApiToken::class)->prefix('auth')->name('api.customer.auth.')->group(function (): void {
    Route::post('/signout', [CustomerApiAuthController::class, 'signout'])->name('signout');
});

Route::middleware(AuthenticateCustomerApiToken::class)->prefix('customer')->name('api.customer.')->group(function (): void {
    Route::get('/dashboard', [CustomerCommerceApiController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [CustomerCommerceApiController::class, 'profile'])->name('profile.show');
    Route::patch('/profile', [CustomerCommerceApiController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [CustomerCommerceApiController::class, 'updatePassword'])->name('password.update');

    Route::get('/addresses', [CustomerCommerceApiController::class, 'addresses'])->name('addresses.index');
    Route::post('/addresses', [CustomerCommerceApiController::class, 'storeAddress'])->name('addresses.store');
    Route::patch('/addresses/{address}', [CustomerCommerceApiController::class, 'updateAddress'])->whereNumber('address')->name('addresses.update');
    Route::delete('/addresses/{address}', [CustomerCommerceApiController::class, 'deleteAddress'])->whereNumber('address')->name('addresses.destroy');
    Route::match(['put', 'patch', 'post'], '/addresses/{address}/default', [CustomerCommerceApiController::class, 'setDefaultAddress'])->whereNumber('address')->name('addresses.default');

    Route::get('/wishlist', [CustomerCommerceApiController::class, 'wishlist'])->name('wishlist.index');
    Route::post('/wishlist/items', [CustomerCommerceApiController::class, 'addWishlistItem'])->name('wishlist.items.store');
    Route::delete('/wishlist/items/{product}', [CustomerCommerceApiController::class, 'removeWishlistItem'])->whereNumber('product')->name('wishlist.items.destroy');

    Route::get('/cart', [CustomerCommerceApiController::class, 'cart'])->name('cart.show');
    Route::post('/cart/items', [CustomerCommerceApiController::class, 'addCartItem'])->name('cart.items.store');
    Route::patch('/cart/items/{item}', [CustomerCommerceApiController::class, 'updateCartItem'])->whereNumber('item')->name('cart.items.update');
    Route::delete('/cart/items/{item}', [CustomerCommerceApiController::class, 'removeCartItem'])->whereNumber('item')->name('cart.items.destroy');
    Route::post('/checkout/quote', [CustomerCommerceApiController::class, 'checkoutQuote'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:60,1')
        ->name('checkout.quote');

    Route::get('/orders', [CustomerCommerceApiController::class, 'orders'])->name('orders.index');
    Route::post('/orders', [CustomerCommerceApiController::class, 'placeOrder'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:15,1')
        ->name('orders.store');
    Route::get('/orders/{order}', [CustomerCommerceApiController::class, 'order'])->whereNumber('order')->name('orders.show');
    Route::post('/orders/{order}/pay', [CustomerCommerceApiController::class, 'initiateOrderPayment'])->whereNumber('order')->name('orders.pay');
    Route::get('/orders/{order}/payment-status', [CustomerCommerceApiController::class, 'orderPaymentStatus'])->whereNumber('order')->name('orders.payment-status');
    Route::post('/orders/{order}/mock-pay', [CustomerCommerceApiController::class, 'mockPayOrder'])->whereNumber('order')->name('orders.mock-pay');
    Route::get('/orders/{order}/tracking', [CustomerCommerceApiController::class, 'orderTracking'])->whereNumber('order')->name('orders.tracking');
    Route::get('/orders/{order}/invoice', [CustomerCommerceApiController::class, 'invoice'])->whereNumber('order')->name('orders.invoice');
    Route::post('/orders/{order}/cancellations', [CustomerCommerceApiController::class, 'requestCancellation'])->whereNumber('order')->name('orders.cancellations.store');
    Route::post('/orders/{order}/returns', [CustomerCommerceApiController::class, 'requestReturn'])->whereNumber('order')->name('orders.returns.store');
});

Route::get('/user', [CustomerApiAuthController::class, 'user'])
    ->middleware(AuthenticateCustomerApiToken::class)
    ->name('api.customer.user');

Route::middleware([...$adminStatefulSession, AuthenticateAdminApiToken::class])->prefix('admin')->name('api.admin.')->group(function (): void {
    Route::get('/auth/me', [AdminApiAuthController::class, 'me'])->name('auth.me');
    Route::post('/auth/logout', [AdminApiAuthController::class, 'logout'])->name('auth.logout');

    Route::post('/newsletter-subscriptions/send', [AdminContentApiController::class, 'sendNewsletter'])
        ->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:3,1')->name('newsletter-subscriptions.send');
    Route::patch('/newsletter-subscriptions/bulk-status', [AdminContentApiController::class, 'bulkStatus'])
        ->name('newsletter-subscriptions.bulk-status');

    Route::get('/contact-messages/export', [AdminContentApiController::class, 'export'])
        ->defaults('resource', 'contact-messages')->name('contact-messages.export');
    Route::get('/newsletter-subscriptions/export', [AdminContentApiController::class, 'export'])
        ->defaults('resource', 'newsletter-subscriptions')->name('newsletter-subscriptions.export');

    foreach ([
        'journal-categories',
        'journals',
        'cms-pages',
        'navigation-items',
        'site-content',
        'faq-categories',
        'faqs',
        'contact-messages',
        'newsletter-subscriptions',
        'product-attributes',
        'taxes',
        'email-templates',
    ] as $resource) {
        Route::get("/{$resource}", [AdminContentApiController::class, 'index'])
            ->defaults('resource', $resource)->name("{$resource}.index");
        Route::get("/{$resource}/{record}", [AdminContentApiController::class, 'show'])
            ->defaults('resource', $resource)->whereNumber('record')->name("{$resource}.show");
        Route::delete("/{$resource}/{record}", [AdminContentApiController::class, 'destroy'])
            ->defaults('resource', $resource)->whereNumber('record')->name("{$resource}.destroy");

        if ($resource !== 'contact-messages') {
            Route::post("/{$resource}", [AdminContentApiController::class, 'store'])
                ->defaults('resource', $resource)->name("{$resource}.store");
            Route::match(['put', 'patch'], "/{$resource}/{record}", [AdminContentApiController::class, 'update'])
                ->defaults('resource', $resource)->whereNumber('record')->name("{$resource}.update");
        }
    }

    foreach (['journals', 'cms-pages', 'faqs'] as $resource) {
        Route::patch("/{$resource}/{record}/publish", [AdminContentApiController::class, 'publish'])
            ->defaults('resource', $resource)->whereNumber('record')->name("{$resource}.publish");
        Route::patch("/{$resource}/{record}/unpublish", [AdminContentApiController::class, 'unpublish'])
            ->defaults('resource', $resource)->whereNumber('record')->name("{$resource}.unpublish");
    }

    foreach (['site-content', 'contact-messages', 'newsletter-subscriptions'] as $resource) {
        Route::patch("/{$resource}/{record}/status", [AdminContentApiController::class, 'status'])
            ->defaults('resource', $resource)->whereNumber('record')->name("{$resource}.status");
    }

    Route::post('/contact-messages/{record}/reply', [AdminContentApiController::class, 'reply'])
        ->defaults('resource', 'contact-messages')->whereNumber('record')->name('contact-messages.reply');
});

Route::get('/home', [SiteApiController::class, 'home'])->name('api.public.home');
Route::get('/site-settings', [SiteApiController::class, 'siteSettings'])->name('api.public.site-settings');
Route::get('/empty-pages', [SiteApiController::class, 'emptyPages'])->name('api.public.empty-pages');
Route::get('/navigation/{location?}', [SiteApiController::class, 'navigation'])->name('api.public.navigation');
Route::get('/categories', [CatalogApiController::class, 'categories'])->name('api.public.categories');

Route::get('/banners', [CatalogApiController::class, 'banners'])->name('api.public.banners');
Route::get('/products', [CatalogApiController::class, 'products'])->name('api.public.products');
Route::get('/search', [CatalogApiController::class, 'products'])->name('api.public.search');
Route::get('/products/{slug}', [CatalogApiController::class, 'product'])->name('api.public.products.show');
Route::get('/about', [SiteApiController::class, 'about'])->name('api.public.about');
Route::get('/contact-us', [SiteApiController::class, 'contactPage'])->name('api.public.contact-page');
Route::get('/contact', [SiteApiController::class, 'contactDetails'])->name('api.public.contact-details');
Route::post('/contact', [SiteApiController::class, 'submitContact'])->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:5,1')->name('api.public.contact.submit');
Route::get('/auth-pages', [SiteApiController::class, 'authPages'])->name('api.public.auth-pages');
Route::get('/auth/pages', [SiteApiController::class, 'authPages'])->name('api.public.auth.pages.alias');
Route::get('/site-content/{page_key}', [SiteApiController::class, 'pageContent'])->name('api.public.site-content');
Route::get('/payment-info', [SiteApiController::class, 'paymentInfo'])->name('api.public.payment-info');
Route::post('/newsletter/subscribe', [SiteApiController::class, 'subscribe'])->middleware(app()->environment('testing') ? 'throttle:100,1' : 'throttle:5,1')->name('api.public.newsletter.subscribe');
Route::get('/faqs', [SiteApiController::class, 'faqs'])->name('api.public.faqs');
Route::get('/faq', [SiteApiController::class, 'faqPage'])->name('api.public.faq');
Route::get('/faq-page', [SiteApiController::class, 'faqPage'])->name('api.public.faq-page');
Route::get('/policies', [SiteApiController::class, 'policies'])->name('api.public.policies');
Route::get('/policies/{policy_slug}', [SiteApiController::class, 'policy'])->name('api.public.policy');

Route::post('/mock-payment/callback', [CustomerCommerceApiController::class, 'mockPaymentCallback'])->name('api.mock-payment.callback');
Route::get('/blogs', [SiteApiController::class, 'blogs'])->name('api.public.blogs');
Route::get('/journal', [SiteApiController::class, 'blogPage'])->name('api.public.journal');
Route::get('/blog-page', [SiteApiController::class, 'blogPage'])->name('api.public.blog-page');
Route::get('/blogs/{blog_slug}', [SiteApiController::class, 'blog'])->name('api.public.blog');
Route::get('/pincode/{code?}', [PincodeApiController::class, 'show'])->name('api.public.pincode.show');
Route::get('/site-settings/design', [SiteApiController::class, 'designSettings'])->name('api.public.site-settings.design');
Route::get('/v1/ui-config/{module?}', [\App\Http\Controllers\Api\UiConfigApiController::class, 'index']);
