<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CapacityRequestController;
use App\Http\Controllers\DomainPortalController;
use App\Http\Controllers\DomainSearchController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\VpsController;
use App\Http\Controllers\IotechSandboxController;

// VPS & Cloud Server Routes
Route::post('/vps/checkout/initiate', [VpsController::class, 'initiateOrder'])->name('vps.checkout.initiate');
Route::post('/vps/checkout/verify',   [VpsController::class, 'verifyOrder'])->name('vps.checkout.verify');
Route::get('/vps/checkout/status',    [VpsController::class, 'checkStatus'])->name('vps.checkout.status');
// IOtech sends a server-side POST webhook AND redirects the browser via GET — accept both
Route::match(['get', 'post'], '/vps/payment/iotech-callback', [VpsController::class, 'iotechCallback'])->name('vps.payment.iotech.callback')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

// ioTec Pay Sandbox (demo / no-key simulation screen)
Route::get('/checkout/iotech-sandbox/{reference}',       [IotechSandboxController::class, 'show'])->name('iotech.sandbox');
Route::post('/checkout/iotech-sandbox/{reference}/pay',  [IotechSandboxController::class, 'processPayment'])->name('iotech.sandbox.pay');
Route::get('/checkout/iotech-sandbox/{reference}/cancel',[IotechSandboxController::class, 'cancel'])->name('iotech.sandbox.cancel');

Route::get('/', function () {
    $partners = \App\Models\Partner::orderBy('order')->get();
    $works = \App\Models\Work::orderBy('order')->get()->groupBy('category');
    $latestBlogs = \App\Models\Blog::where('is_published', true)->latest('published_at')->take(3)->get();
    $reviews = \App\Models\Review::where('approved', true)->latest()->get();
    return view('landing', compact('partners', 'works', 'latestBlogs', 'reviews'));
})->middleware(\App\Http\Middleware\TrackVisit::class);

Route::get('/storage/{path}', [\App\Http\Controllers\ImageController::class, 'show'])->where('path', '.*');

Route::get('/terms-and-conditions', function () {
    return view('terms');
})->name('terms');
Route::redirect('/terms', '/terms-and-conditions');

Route::get('/api/domain-search', [DomainSearchController::class, 'check'])->name('domain.search')->middleware('throttle:30,1');
Route::post('/domains/order', [DomainPortalController::class, 'order'])->name('domain.order')->middleware('throttle:10,1');
Route::get('/domains/{order}/pay', [DomainPortalController::class, 'payNow'])->name('domain.pay');
Route::get('/domains/paystack/callback', [DomainPortalController::class, 'paystackCallback'])->name('domain.paystack.callback');
Route::match(['get', 'post'], '/domains/iotech/callback', [DomainPortalController::class, 'iotechCallback'])->name('domain.iotech.callback')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::get('/my-domains', [DomainPortalController::class, 'portal'])->name('domain.portal');
Route::post('/my-domains/login', [DomainPortalController::class, 'login'])->name('domain.portal.login')->middleware('throttle:8,1');
Route::post('/my-domains/register', [DomainPortalController::class, 'register'])->name('domain.portal.register')->middleware('throttle:5,1');
Route::post('/my-domains/verify-otp', [DomainPortalController::class, 'verifyOtp'])->name('domain.portal.verifyOtp')->middleware('throttle:5,1');
Route::post('/my-domains/resend-otp', [DomainPortalController::class, 'resendOtp'])->name('domain.portal.resendOtp')->middleware('throttle:3,1');
Route::post('/my-domains/vps-tier', [DomainPortalController::class, 'orderVpsTier'])->name('domain.portal.vpsTier')->middleware('throttle:10,1');
Route::post('/my-domains/{order}/dns', [DomainPortalController::class, 'addDnsRecord'])->name('domain.portal.dns.store');
Route::delete('/my-domains/{order}/dns/{recordId}', [DomainPortalController::class, 'deleteDnsRecord'])->name('domain.portal.dns.destroy');
Route::post('/my-domains/logout', [DomainPortalController::class, 'logout'])->name('domain.portal.logout');

Route::get('/api/stats', function () {
    try {
        $today = \App\Models\Visit::whereDate('created_at', \Illuminate\Support\Carbon::today())->count();
        $active = \App\Models\Visit::where('created_at', '>=', \Illuminate\Support\Carbon::now()->subMinutes(5))
            ->distinct()
            ->count('ip_address');
        
        $regions = ['North Node', 'Central Hub', 'South Gateway', 'West Terminal', 'Coast Uplink'];
        $region = $regions[array_rand($regions)];
        
        return response()->json([
            'today' => $today,
            'active' => $active,
            'label' => $region,
            'time' => now()->format('H:i:s'),
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Google OAuth routes removed – reading blogs no longer requires Google sign‑in

Route::post('/capacity-request', [CapacityRequestController::class, 'store'])->name('capacity.request');

Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard')->middleware('auth');

// Tech Meet and Greet
use App\Http\Controllers\MeetGreetController;
Route::get('/meet-greet', [MeetGreetController::class, 'index'])->name('meet-greet');
Route::get('/meet-greet/register', [MeetGreetController::class, 'showRegister'])->name('meet-greet.register');
Route::post('/meet-greet/apply', [MeetGreetController::class, 'apply'])->name('meet-greet.apply');

// Meet-greet Payment routes
Route::post('/meet-greet/payment/initiate',           [MeetGreetController::class, 'initiatePayment'])->name('meet-greet.payment.initiate');
Route::get('/meet-greet/payment/check',               [MeetGreetController::class, 'checkPayment'])->name('meet-greet.payment.check');
Route::get('/meet-greet/payment/verify-paystack',     [MeetGreetController::class, 'verifyPaystack'])->name('meet-greet.payment.verify');
Route::post('/meet-greet/payment/downloaded',         [MeetGreetController::class, 'markDownloaded'])->name('meet-greet.payment.downloaded');

// Webhook callbacks (excluded from CSRF via VerifyCsrfToken or csrf_except)
Route::post('/meet-greet/payment/iotech-callback',    [MeetGreetController::class, 'iotechCallback'])->name('meet-greet.payment.iotech-callback')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/meet-greet/payment/paystack-callback',  [MeetGreetController::class, 'paystackCallback'])->name('meet-greet.payment.paystack-callback')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/meet-greet', [MeetGreetController::class, 'adminIndex'])->name('meet-greet.index');
    Route::post('/meet-greet/settings', [MeetGreetController::class, 'updateSettings'])->name('meet-greet.settings.update');
    Route::post('/meet-greet/slides', [MeetGreetController::class, 'storeSlide'])->name('meet-greet.slides.store');
    Route::delete('/meet-greet/slides/{slide}', [MeetGreetController::class, 'deleteSlide'])->name('meet-greet.slides.delete');
    Route::post('/meet-greet/announcements', [MeetGreetController::class, 'storeAnnouncement'])->name('meet-greet.announcements.store');
    Route::post('/meet-greet/announcements/{announcement}/toggle', [MeetGreetController::class, 'toggleAnnouncement'])->name('meet-greet.announcements.toggle');
    Route::delete('/meet-greet/announcements/{announcement}', [MeetGreetController::class, 'deleteAnnouncement'])->name('meet-greet.announcements.delete');
    Route::delete('/meet-greet/applications/{application}', [MeetGreetController::class, 'deleteApplication'])->name('meet-greet.applications.delete');
    Route::patch('/meet-greet/applications/{application}/status', [MeetGreetController::class, 'updateApplicationStatus'])->name('meet-greet.applications.status');
    Route::get('/meet-greet/applications/export', [MeetGreetController::class, 'exportApplications'])->name('meet-greet.applications.export');

    // Partner Management
    Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'store'])->name('settings.store');

    Route::get('/partners', [AdminController::class, 'managePartners'])->name('partners.index');
    Route::post('/partners', [AdminController::class, 'storePartner'])->name('partners.store');
    Route::delete('/partners/{partner}', [AdminController::class, 'deletePartner'])->name('partners.delete');

    // Work Portfolio Management
    Route::get('/works', [AdminController::class, 'manageWorks'])->name('works.index');
    Route::post('/works', [AdminController::class, 'storeWork'])->name('works.store');
    Route::delete('/works/{work}', [AdminController::class, 'deleteWork'])->name('works.delete');

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('invoices.download');
    Route::post('/invoices/{invoice}/send', [InvoiceController::class, 'send'])->name('invoices.send');
    Route::post('/invoices/{invoice}/payment', [InvoiceController::class, 'updatePayment'])->name('invoices.payment');
    Route::post('/invoices/{invoice}/clear', [InvoiceController::class, 'clear'])->name('invoices.clear');

    // Google Sign‑Ups
    Route::get('/google-signups', [\App\Http\Controllers\Admin\GoogleUserController::class, 'index'])->name('google.signups');

    // Mailing List
    Route::post('/subscribers/broadcast', [\App\Http\Controllers\Admin\SubscriberController::class, 'broadcast'])->name('subscribers.broadcast');
    Route::post('/subscribers/send-offer', [\App\Http\Controllers\Admin\SubscriberController::class, 'sendOffer'])->name('subscribers.sendOffer');
    Route::post('/subscribers/import', [\App\Http\Controllers\Admin\SubscriberController::class, 'import'])->name('subscribers.import');
    Route::resource('subscribers', \App\Http\Controllers\Admin\SubscriberController::class)->only(['index', 'store', 'destroy']);

    // Share blog with Google‑signed‑up users
    // Share blog with Google‑signed‑up users (custom action)
    Route::resource('blogs', AdminBlogController::class);
    Route::post('blogs/{blog}/share-google', [AdminBlogController::class, 'shareWithGoogle'])
        ->name('blogs.shareGoogle');



    Route::get('/top-blogs/export', [AdminController::class, 'exportTopBlogs'])->name('top_blogs.export');

    // Admin Shop Management
    Route::get('/shop', [\App\Http\Controllers\Admin\ShopManagementController::class, 'index'])->name('shop.index');
    Route::post('/shop/product', [\App\Http\Controllers\Admin\ShopManagementController::class, 'storeProduct'])->name('shop.store');
    Route::patch('/shop/product/{product}', [\App\Http\Controllers\Admin\ShopManagementController::class, 'updateProduct'])->name('shop.update');
    Route::delete('/shop/product/{product}', [\App\Http\Controllers\Admin\ShopManagementController::class, 'deleteProduct'])->name('shop.delete');
    Route::get('/shop/orders', [\App\Http\Controllers\Admin\ShopManagementController::class, 'orders'])->name('shop.orders');
    Route::patch('/shop/orders/{order}', [\App\Http\Controllers\Admin\ShopManagementController::class, 'updateOrderStatus'])->name('shop.orders.update');
    // These routes are named admin.shop.* because they live inside the admin middleware group

    // Admin Review Management
    Route::get('/reviews', [\App\Http\Controllers\Admin\ReviewManagementController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/approve', [\App\Http\Controllers\Admin\ReviewManagementController::class, 'approve'])->name('reviews.approve');
    Route::delete('/reviews/{review}', [\App\Http\Controllers\Admin\ReviewManagementController::class, 'destroy'])->name('reviews.delete');

    // Admin WhatsApp Inquiries & Ideas
    Route::get('/whatsapp-inquiries', [\App\Http\Controllers\Admin\WhatsAppInquiryController::class, 'index'])->name('inquiries.index');

    // Admin WhatsApp QR Scanner & Server Sync
    Route::get('/whatsapp-connect', [\App\Http\Controllers\Admin\WhatsAppConnectionController::class, 'index'])->name('whatsapp.connect');
    Route::get('/whatsapp-connect/status', [\App\Http\Controllers\Admin\WhatsAppConnectionController::class, 'status'])->name('whatsapp.status');
    Route::post('/whatsapp-connect/reconnect', [\App\Http\Controllers\Admin\WhatsAppConnectionController::class, 'reconnect'])->name('whatsapp.reconnect');
    Route::post('/whatsapp-connect/logout', [\App\Http\Controllers\Admin\WhatsAppConnectionController::class, 'logout'])->name('whatsapp.logout');
    Route::post('/whatsapp-connect/pairing-code', [\App\Http\Controllers\Admin\WhatsAppConnectionController::class, 'pairingCode'])->name('whatsapp.pairing-code');
    Route::post('/whatsapp-connect/test-message', [\App\Http\Controllers\Admin\WhatsAppConnectionController::class, 'testMessage'])->name('whatsapp.test-message');

    // Domain Orders Management
    Route::get('/domains', [DomainPortalController::class, 'adminIndex'])->name('domains.index');
    Route::patch('/domains/{order}', [DomainPortalController::class, 'adminUpdate'])->name('domains.update');
    Route::post('/domains/{order}/cloudflare', [DomainPortalController::class, 'adminProvisionCloudflare'])->name('domains.cloudflare');
    Route::post('/whatsapp-inquiries/send-reply', [\App\Http\Controllers\Admin\WhatsAppInquiryController::class, 'sendReply'])->name('inquiries.send-reply');
    Route::patch('/whatsapp-inquiries/{inquiry}', [\App\Http\Controllers\Admin\WhatsAppInquiryController::class, 'updateStatus'])->name('inquiries.update');
    Route::delete('/whatsapp-inquiries/{inquiry}', [\App\Http\Controllers\Admin\WhatsAppInquiryController::class, 'destroy'])->name('inquiries.destroy');
    Route::post('/whatsapp-payments/{payment}/confirm', [\App\Http\Controllers\WhatsAppPaymentController::class, 'adminConfirm'])->name('whatsapp.payments.confirm');
});

Route::post('/reviews', [\App\Http\Controllers\Admin\ReviewManagementController::class, 'store'])->name('reviews.store');

// Public Shop Routes
Route::get('/shop', [\App\Http\Controllers\ShopController::class, 'index'])->name('shop.catalog');
Route::get('/shop/product/{product}', [\App\Http\Controllers\ShopController::class, 'show'])->name('shop.show');
Route::get('/cart', [\App\Http\Controllers\ShopController::class, 'cart'])->name('shop.cart');
Route::post('/cart/add/{product}', [\App\Http\Controllers\ShopController::class, 'addToCart'])->name('shop.cart.add');
Route::post('/cart/remove/{id}', [\App\Http\Controllers\ShopController::class, 'removeFromCart'])->name('shop.cart.remove');
Route::post('/checkout', [\App\Http\Controllers\ShopController::class, 'checkout'])->name('shop.checkout');
Route::match(['get', 'post'], '/payment/callback', [\App\Http\Controllers\ShopController::class, 'callback'])->name('shop.callback')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::get('/shop/checkout/pending/{reference}', [\App\Http\Controllers\ShopController::class, 'pendingStatus'])->name('shop.checkout.pending');
Route::get('/shop/checkout/status', [\App\Http\Controllers\ShopController::class, 'checkStatus'])->name('shop.checkout.status');
Route::get('/shop/currency/{code}', [\App\Http\Controllers\ShopController::class, 'changeCurrency'])->name('shop.currency');
Route::get('/shop/order/success/{order}', [\App\Http\Controllers\ShopController::class, 'orderSuccess'])->name('shop.order.success');

// Public Blogs
Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
Route::get('/blogs/{slug}', [BlogController::class, 'show'])->name('blogs.show');
Route::post('/subscribe', [SubscriberController::class, 'store'])->name('subscribers.store');
Route::get('/download-app', function () {
    return view('blogs.download-app');
})->name('app.download');

// WhatsApp Direct Payment Callback & Semi-Webview Paywall (ioTec & Paystack)
Route::get('/whatsapp/pay/{reference}', [\App\Http\Controllers\WhatsAppPaymentController::class, 'showPaywall'])
    ->name('whatsapp.payment.paywall');
Route::post('/whatsapp/pay/{reference}/trigger', [\App\Http\Controllers\WhatsAppPaymentController::class, 'triggerPrompt'])
    ->name('whatsapp.payment.trigger')
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::get('/whatsapp/pay/{reference}/status', [\App\Http\Controllers\WhatsAppPaymentController::class, 'checkStatus'])
    ->name('whatsapp.payment.status');
Route::match(['get', 'post'], '/whatsapp/payment/callback', [\App\Http\Controllers\WhatsAppPaymentController::class, 'callback'])
    ->name('whatsapp.payment.callback')
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

// WhatsApp Baileys Bot API Endpoints
Route::prefix('api/whatsapp')->group(function () {
    Route::post('/incoming', [\App\Http\Controllers\Api\WhatsAppBotController::class, 'incoming'])
        ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
    Route::post('/send', [\App\Http\Controllers\Api\WhatsAppBotController::class, 'send'])
        ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
    Route::get('/status', [\App\Http\Controllers\Api\WhatsAppBotController::class, 'status']);
});

// Block access to common scanner paths like phpmyadmin
Route::any('/phpmyadmin', function () {
    abort(404);
});
Route::any('/pma', function () {
    abort(404);
});

