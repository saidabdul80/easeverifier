<?php

use App\Http\Controllers\Admin\AshMirrorController as AdminAshMirrorController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\CampaignEmailController as AdminCampaignEmailController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
// Controllers
use App\Http\Controllers\Admin\KycController as AdminKycController;
use App\Http\Controllers\Admin\NaijaKitchenController as AdminNaijaKitchenController;
use App\Http\Controllers\Admin\NaijaKitchenPremiumController as AdminNaijaKitchenPremiumController;
use App\Http\Controllers\Admin\NaijaKitchenRecipeController as AdminNaijaKitchenRecipeController;
use App\Http\Controllers\Admin\PaygoUserController as AdminPaygoUserController;
use App\Http\Controllers\Admin\PaystackSplitLedgerController as AdminPaystackSplitLedgerController;
use App\Http\Controllers\Admin\ProviderController as AdminProviderController;
use App\Http\Controllers\Admin\ResultPinController as AdminResultPinController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Admin\VerificationController as AdminVerificationController;
use App\Http\Controllers\Admin\WalletController as AdminWalletController;
use App\Http\Controllers\AshMirrorPrivacyController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\Customer\ApiKeyController;
use App\Http\Controllers\Customer\BranchController as CustomerBranchController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\KycController as CustomerKycController;
use App\Http\Controllers\Customer\PaygoServiceController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\PaystackSplitLedgerController as CustomerPaystackSplitLedgerController;
use App\Http\Controllers\Customer\ResultPinController as CustomerResultPinController;
use App\Http\Controllers\Customer\TransactionController as CustomerTransactionController;
use App\Http\Controllers\Customer\VerificationController as CustomerVerificationController;
use App\Http\Controllers\Customer\WalletController as CustomerWalletController;
use App\Http\Controllers\DocumentationLibraryController;
use App\Http\Controllers\NaijaKitchenPaidController;
use App\Http\Controllers\PaystackDemoController;
use App\Http\Controllers\PublicPaygoVerificationController;
use App\Http\Controllers\PublicResultPinController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/.well-known/acme-challenge/{token}', function (string $token) {
    $challengePath = public_path(".well-known/acme-challenge/{$token}");

    abort_unless(is_file($challengePath), 404);

    return response()->file($challengePath, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->where('token', '[A-Za-z0-9._-]+');

// SEO Routes
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
        'hottestPosts' => \App\Models\BlogPost::with('author:id,name')
            ->published()
            ->orderByDesc('views')
            ->limit(3)
            ->get(),
        'resultPinProducts' => \App\Models\ResultPinProduct::active()
            ->ordered()
            ->get(['id', 'name', 'board', 'price']),
    ]);
})->name('home');

// Public Pages
Route::get('/services', function () {
    $services = \App\Models\VerificationService::where('is_active', true)
        ->orderBy('sort_order')
        ->get();

    return Inertia::render('Services', [
        'services' => $services,
    ]);
})->name('services');

Route::get('/pricing', function () {
    $services = \App\Models\VerificationService::where('is_active', true)
        ->orderBy('sort_order')
        ->get();

    return Inertia::render('Pricing', [
        'services' => $services,
    ]);
})->name('pricing');

Route::get('/result-pins', [PublicResultPinController::class, 'index'])->name('public.result-pins.index');
Route::get('/result-pins/kit/{referralCode}/{email?}', [PublicResultPinController::class, 'kit'])->name('public.result-pins.kit');
Route::post('/result-pins/purchase', [PublicResultPinController::class, 'purchase'])->name('public.result-pins.purchase');
Route::get('/result-pins/callback', [PublicResultPinController::class, 'callback'])->name('public.result-pins.callback');
Route::get('/result-pins/login', [PublicResultPinController::class, 'login'])->name('public.result-pins.login');
Route::post('/result-pins/login', [PublicResultPinController::class, 'loginWithEmail'])->name('public.result-pins.login.store');
Route::get('/result-pins/my-pins', [PublicResultPinController::class, 'orders'])->name('public.result-pins.orders');
Route::get('/result-pins/orders/{order:reference}', [PublicResultPinController::class, 'show'])->name('public.result-pins.show');

Route::post('/paygo/demo/payment/initialize', [PaystackDemoController::class, 'initialize'])->middleware('throttle:5,1')->name('paygo.demo.initialize');
Route::post('/paygo/demo/payment/verify', [PaystackDemoController::class, 'verify'])->middleware('throttle:30,1')->name('paygo.demo.verify');
Route::get('/paygo/demo/payment/frame/{accessCode}', [PaystackDemoController::class, 'frame'])->middleware('signed')->name('paygo.demo.frame');
Route::get('/paygo/demo/payment/callback', [PaystackDemoController::class, 'callback'])->name('paygo.demo.callback');
Route::match(['get', 'post'], '/paygo/{publicSlug}/initiate/{nin?}', [PublicPaygoVerificationController::class, 'initiate'])->name('paygo.initiate');
Route::get('/paygo/callback', [PublicPaygoVerificationController::class, 'callback'])->name('paygo.callback');
Route::get('/paygo/results/customer/{referralCode}', [PublicPaygoVerificationController::class, 'resultCustomer'])->name('paygo.results.customer');
Route::get('/paygo/results/paid/{reference}', [PublicPaygoVerificationController::class, 'resultPaid'])->name('paygo.results.paid');
Route::get('/paygo/results/{publicSlug}/schools', [PublicPaygoVerificationController::class, 'resultSchools'])->name('paygo.results.schools');
Route::match(['get', 'post'], '/paygo/results/{publicSlug}', [PublicPaygoVerificationController::class, 'resultService'])->name('paygo.results.service');

Route::get('/documentation', function () {
    return Inertia::render('Documentation');
})->name('documentation');

Route::get('/documentation/libraries/{language}', [DocumentationLibraryController::class, 'download'])
    ->whereIn('language', ['php', 'javascript'])
    ->name('documentation.libraries.download');

Route::post('/documentation/libraries/run', [DocumentationLibraryController::class, 'run'])
    ->middleware('throttle:30,1')
    ->name('documentation.libraries.run');

Route::get('/about', function () {
    return Inertia::render('About');
})->name('about');

Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', '[A-Za-z0-9\-]+')->name('blog.show');

Route::get('/editorial-policy', function () {
    return Inertia::render('EditorialPolicy', ['byline' => \App\Support\BlogMeta::byline()])
        ->withViewData(['seo' => [
            'title' => 'Editorial Policy | EaseVerifier Blog',
            'description' => 'Who writes the EaseVerifier blog, how we research and fact-check posts, how we handle corrections, and our independence from government agencies.',
            'canonical' => url('/editorial-policy'),
            'og_type' => 'website',
            'image' => null,
            'schema' => null,
        ]]);
})->name('editorial-policy');

Route::get('/contact', function () {
    return Inertia::render('Contact');
})->name('contact');

Route::get('/privacy', function () {
    return Inertia::render('PrivacyPolicy');
})->name('privacy');

Route::get('/terms', function () {
    return Inertia::render('TermsOfService');
})->name('terms');

Route::get('/cookies', function () {
    return Inertia::render('CookiePolicy');
})->name('cookies');

// Dashboard redirect based on role
Route::get('dashboard', function () {
    $user = auth()->user();

    if ($user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('customer.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::impersonate();
});

// Admin Routes
Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('customer-options', [AdminDashboardController::class, 'customerOptions'])->name('customer-options');

    Route::get('kyc', [AdminKycController::class, 'index'])->name('kyc.index');
    Route::get('kyc/{submission}', [AdminKycController::class, 'show'])->name('kyc.show');
    Route::post('kyc/{submission}/review', [AdminKycController::class, 'review'])->name('kyc.review');
    Route::get('kyc/{submission}/documents/{document}', [AdminKycController::class, 'document'])->name('kyc.document');

    // Customers
    Route::resource('customers', AdminCustomerController::class);
    Route::post('customers/{customer}/pricing', [AdminCustomerController::class, 'updatePricing'])->name('customers.pricing');
    Route::post('customers/{customer}/result-pin-pricing', [AdminCustomerController::class, 'updateResultPinPricing'])->name('customers.result-pin-pricing');
    Route::post('customers/{customer}/result-fetch-access', [AdminCustomerController::class, 'updateResultFetchAccess'])->name('customers.result-fetch-access');
    Route::post('customers/{customer}/paygo-result-services/{service}', [AdminCustomerController::class, 'updateResultPaygoService'])->name('customers.paygo-result-services.update');
    Route::get('paystack-banks', [AdminCustomerController::class, 'paystackBanks'])->name('paystack.banks');
    Route::post('customers/{customer}/paystack-splits', [AdminCustomerController::class, 'updatePaystackSplits'])->name('customers.paystack-splits.update');
    Route::post('customers/{customer}/paystack-gateway', [AdminCustomerController::class, 'updatePaystackGateway'])->name('customers.paystack-gateway.update');

    // Services
    Route::resource('services', AdminServiceController::class);

    // Providers
    Route::get('services/{service}/providers/create', [AdminProviderController::class, 'create'])->name('providers.create');
    Route::post('services/{service}/providers', [AdminProviderController::class, 'store'])->name('providers.store');
    Route::get('providers/{provider}/edit', [AdminProviderController::class, 'edit'])->name('providers.edit');
    Route::put('providers/{provider}', [AdminProviderController::class, 'update'])->name('providers.update');
    Route::delete('providers/{provider}', [AdminProviderController::class, 'destroy'])->name('providers.destroy');
    Route::post('providers/{provider}/toggle', [AdminProviderController::class, 'toggleStatus'])->name('providers.toggle');

    // Wallets
    Route::get('wallets', [AdminWalletController::class, 'index'])->name('wallets.index');
    Route::post('customers/{customer}/wallet/credit', [AdminWalletController::class, 'credit'])->name('wallets.credit');
    Route::post('customers/{customer}/wallet/debit', [AdminWalletController::class, 'debit'])->name('wallets.debit');

    // Transactions
    Route::get('transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');
    Route::get('transactions/export', [AdminTransactionController::class, 'export'])->name('transactions.export');
    Route::get('transactions/{transaction}', [AdminTransactionController::class, 'show'])->name('transactions.show');
    Route::get('paystack-splits', [AdminPaystackSplitLedgerController::class, 'index'])->name('paystack-splits.index');
    Route::get('paygo-users', [AdminPaygoUserController::class, 'index'])->name('paygo-users.index');

    // Verifications
    Route::get('verifications', [AdminVerificationController::class, 'index'])->name('verifications.index');
    Route::get('verifications/export', [AdminVerificationController::class, 'export'])->name('verifications.export');
    Route::get('verifications/{verification}', [AdminVerificationController::class, 'show'])->name('verifications.show');

    // Blog
    Route::resource('blog', AdminBlogController::class)->except(['show']);

    // Campaign Emails
    Route::get('campaign-emails', [AdminCampaignEmailController::class, 'index'])->name('campaign-emails.index');
    Route::get('campaign-emails/create', [AdminCampaignEmailController::class, 'create'])->name('campaign-emails.create');
    Route::post('campaign-emails', [AdminCampaignEmailController::class, 'store'])->name('campaign-emails.store');

    // Result PINs
    Route::get('result-pins', [AdminResultPinController::class, 'index'])->name('result-pins.index');
    Route::post('result-pins/sync', [AdminResultPinController::class, 'sync'])->name('result-pins.sync');
    Route::post('result-pins/purchase', [AdminResultPinController::class, 'purchase'])->name('result-pins.purchase');
    Route::get('result-pins/callback', [AdminResultPinController::class, 'callback'])->name('result-pins.callback');
    Route::put('result-pins/products/{product}', [AdminResultPinController::class, 'updateProductPrice'])->name('result-pins.products.update');

    // AshMirror mobile app
    Route::get('ash-mirror', [AdminAshMirrorController::class, 'index'])->name('ash-mirror.index');
    Route::put('ash-mirror/ads', [AdminAshMirrorController::class, 'updateAds'])->name('ash-mirror.ads.update');

    // Naija Kitchen mobile app
    Route::get('naija-kitchen', [AdminNaijaKitchenController::class, 'index'])->name('naija-kitchen.index');
    Route::get('naija-kitchen/users/{naijaKitchenUser}', [AdminNaijaKitchenController::class, 'show'])->name('naija-kitchen.users.show');
    Route::post('naija-kitchen/feedback/{feedback}/toggle', [AdminNaijaKitchenController::class, 'toggleFeedback'])->name('naija-kitchen.feedback.toggle');
    Route::get('naija-kitchen/recipes/create', [AdminNaijaKitchenRecipeController::class, 'create'])->name('naija-kitchen.recipes.create');
    Route::post('naija-kitchen/recipes', [AdminNaijaKitchenRecipeController::class, 'store'])->name('naija-kitchen.recipes.store');
    Route::get('naija-kitchen/recipes/{recipe}/edit', [AdminNaijaKitchenRecipeController::class, 'edit'])->name('naija-kitchen.recipes.edit');
    Route::put('naija-kitchen/recipes/{recipe}', [AdminNaijaKitchenRecipeController::class, 'update'])->name('naija-kitchen.recipes.update');
    Route::delete('naija-kitchen/recipes/{recipe}', [AdminNaijaKitchenRecipeController::class, 'destroy'])->name('naija-kitchen.recipes.destroy');
    Route::post('naija-kitchen/recipes/{recipe}/photo', [AdminNaijaKitchenRecipeController::class, 'storePhoto'])->name('naija-kitchen.recipes.photo.store');
    Route::delete('naija-kitchen/recipes/{recipe}/photo', [AdminNaijaKitchenRecipeController::class, 'destroyPhoto'])->name('naija-kitchen.recipes.photo.destroy');
    Route::put('naija-kitchen/ingredients/{ingredient}', [AdminNaijaKitchenRecipeController::class, 'updateIngredient'])->name('naija-kitchen.ingredients.update');
    Route::put('naija-kitchen/settings/{section}', [AdminNaijaKitchenPremiumController::class, 'updateSettings'])->whereIn('section', ['premium', 'referral', 'ads', 'updates'])->name('naija-kitchen.settings.update');
    Route::post('naija-kitchen/plans', [AdminNaijaKitchenPremiumController::class, 'storePlan'])->name('naija-kitchen.plans.store');
    Route::put('naija-kitchen/plans/{plan}', [AdminNaijaKitchenPremiumController::class, 'updatePlan'])->name('naija-kitchen.plans.update');
    Route::post('naija-kitchen/coupons', [AdminNaijaKitchenPremiumController::class, 'storeCoupons'])->name('naija-kitchen.coupons.store');
    Route::post('naija-kitchen/coupons/{coupon}/toggle', [AdminNaijaKitchenPremiumController::class, 'toggleCoupon'])->name('naija-kitchen.coupons.toggle');
    Route::post('naija-kitchen/users/{naijaKitchenUser}/premium', [AdminNaijaKitchenPremiumController::class, 'givePremium'])->name('naija-kitchen.users.premium.store');
    Route::delete('naija-kitchen/users/{naijaKitchenUser}/premium', [AdminNaijaKitchenPremiumController::class, 'endPremium'])->name('naija-kitchen.users.premium.destroy');
});

// Customer Routes
Route::middleware(['auth', 'verified', 'role:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/', [CustomerDashboardController::class, 'index'])->name('dashboard');

    Route::get('kyc', [CustomerKycController::class, 'index'])->name('kyc.index');
    Route::post('kyc', [CustomerKycController::class, 'store'])->name('kyc.store');
    Route::get('kyc/{submission}/documents/{document}', [CustomerKycController::class, 'document'])->name('kyc.document');

    // Verification
    Route::get('verify', [CustomerVerificationController::class, 'index'])->name('verification.index');
    Route::get('verify/{service}/form-fields', [CustomerVerificationController::class, 'resultFormFields'])->name('verification.result-form');
    Route::get('verify/{service}/schools', [CustomerVerificationController::class, 'resultSchools'])->name('verification.result-schools');
    Route::get('verify/{service}', [CustomerVerificationController::class, 'show'])->name('verification.show');
    Route::post('verify/{service}', [CustomerVerificationController::class, 'verify'])->name('verification.verify');
    Route::get('history', [CustomerVerificationController::class, 'history'])->name('verification.history');
    Route::get('history/export', [CustomerVerificationController::class, 'exportHistory'])->name('verification.export');
    Route::get('history/{verification}', [CustomerVerificationController::class, 'showResult'])->name('verification.result');
    Route::get('verification/{verification}', [CustomerVerificationController::class, 'showResult'])->name('verification.show-result');
    Route::get('verification/{verification}/download', [CustomerVerificationController::class, 'download'])->name('verification.download');

    // Result PINs
    Route::get('result-pins', [CustomerResultPinController::class, 'index'])->name('result-pins.index');
    Route::post('result-pins/purchase', [CustomerResultPinController::class, 'purchase'])->name('result-pins.purchase');
    Route::get('result-pins/{order}', [CustomerResultPinController::class, 'show'])->name('result-pins.show');

    // Wallet
    Route::get('wallet', [CustomerWalletController::class, 'index'])->name('wallet.index');
    Route::get('wallet/export', [CustomerWalletController::class, 'export'])->name('wallet.export');
    Route::get('wallet/fund', [CustomerWalletController::class, 'fund'])->name('wallet.fund');

    // Transactions
    Route::get('transactions', [CustomerTransactionController::class, 'index'])->name('transactions.index');
    Route::get('transactions/export', [CustomerTransactionController::class, 'export'])->name('transactions.export');
    Route::get('transactions/{transaction}', [CustomerTransactionController::class, 'show'])->name('transactions.show');

    // Payments (Paystack)
    Route::post('payment/initialize', [PaymentController::class, 'initialize'])->name('payment.initialize');
    Route::get('payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');

    // API Keys
    Route::get('api', [ApiKeyController::class, 'index'])->name('api.index');
    Route::post('api/keys', [ApiKeyController::class, 'store'])->name('api.store');
    Route::post('api/keys/{apiKey}/regenerate', [ApiKeyController::class, 'regenerate'])->name('api.regenerate');
    Route::post('api/keys/{apiKey}/toggle', [ApiKeyController::class, 'toggle'])->name('api.toggle');
    Route::delete('api/keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('api.destroy');
    Route::get('api/documentation', [ApiKeyController::class, 'documentation'])->name('api.documentation');
    Route::post('api/webhook', [ApiKeyController::class, 'updateWebhook'])->name('api.webhook');

    // Pay-on-the-go verification services
    Route::get('paygo-services', [PaygoServiceController::class, 'index'])->name('paygo.index');
    Route::get('paygo-analytics', fn () => redirect()->route('customer.paygo.index'))->name('paygo.analytics');
    Route::get('paygo-transactions', [PaygoServiceController::class, 'transactions'])->name('paygo.transactions');
    Route::post('paygo-services', [PaygoServiceController::class, 'store'])->name('paygo.store');
    Route::get('paygo-services/{paygoService}/transactions', [PaygoServiceController::class, 'serviceTransactions'])->name('paygo.service-transactions');
    Route::get('paygo-splits', [CustomerPaystackSplitLedgerController::class, 'index'])->name('paygo.splits');
    Route::put('paygo-services/{paygoService}', [PaygoServiceController::class, 'update'])->name('paygo.update');
    Route::post('paygo-services/{paygoService}/toggle', [PaygoServiceController::class, 'toggle'])->name('paygo.toggle');
    Route::delete('paygo-services/{paygoService}', [PaygoServiceController::class, 'destroy'])->name('paygo.destroy');
    Route::post('paygo-wallet/withdraw', [PaygoServiceController::class, 'withdraw'])->name('paygo.withdraw');

    // Branches
    Route::get('branches', [CustomerBranchController::class, 'index'])->name('branches.index');
    Route::post('branches', [CustomerBranchController::class, 'store'])->name('branches.store');
    Route::put('branches/{branch}', [CustomerBranchController::class, 'update'])->name('branches.update');
    Route::post('branches/transfer', [CustomerBranchController::class, 'transfer'])->name('branches.transfer');

    // Dedicated Virtual Accounts
    Route::post('payment/dedicated-account/create', [PaymentController::class, 'createDedicatedAccount'])->name('payment.dva.create');
    Route::get('payment/dedicated-accounts', [PaymentController::class, 'getDedicatedAccounts'])->name('payment.dva.list');

});

// AshMirror's privacy policy, linked from Google Play and the app
Route::get('ash-mirror/privacy', AshMirrorPrivacyController::class)->middleware('throttle:60,1')->name('ash-mirror.privacy');

// Where Paystack sends people after paying in the Naija Kitchen app
Route::get('naija-kitchen/paid', NaijaKitchenPaidController::class)->middleware('throttle:30,1')->name('naija-kitchen.paid');

require __DIR__.'/naija-kitchen.php';

// Paystack Webhook (no auth required)
Route::post('webhook/paystack', [PaymentController::class, 'webhook'])->name('webhook.paystack');

// // Wallet update route (open - for admin use only, remove in production or add IP restriction)
// Route::get('update-wallet/{user_id}/{amount}', function ($user_id, $amount) {
//     $wallet = \App\Models\Wallet::where('user_id', $user_id)->first();

//     if (! $wallet) {
//         return response()->json([
//             'success' => false,
//             'message' => 'Wallet not found for user ID: '.$user_id,
//         ], 404);
//     }

//     $oldBalance = $wallet->balance;
//     $newBalance = (float) $amount;

//     \Illuminate\Support\Facades\DB::transaction(function () use ($wallet, $newBalance) {
//         $lockedWallet = \App\Models\Wallet::where('id', $wallet->id)->lockForUpdate()->first();
//         $lockedWallet->balance = $newBalance;
//         $lockedWallet->save();
//     });

//     $wallet->refresh();

//     return response()->json([
//         'success' => true,
//         'message' => 'Wallet balance updated',
//         'data' => [
//             'user_id' => (int) $user_id,
//             'old_balance' => $oldBalance,
//             'new_balance' => $wallet->balance,
//         ],
//     ]);
// })->name('wallet.update');

require __DIR__.'/settings.php';
