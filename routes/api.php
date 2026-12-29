<?php

use App\Http\Controllers\Api\AshMirror\ConfigController as AshMirrorConfigController;
use App\Http\Controllers\Api\BlogController as PublicBlogController;
use App\Http\Controllers\Api\NaijaKitchen\AuthController as NaijaKitchenAuthController;
use App\Http\Controllers\Api\NaijaKitchen\CatalogueController as NaijaKitchenCatalogueController;
use App\Http\Controllers\Api\NaijaKitchen\CheckoutController as NaijaKitchenCheckoutController;
use App\Http\Controllers\Api\NaijaKitchen\DeviceController as NaijaKitchenDeviceController;
use App\Http\Controllers\Api\NaijaKitchen\EventController as NaijaKitchenEventController;
use App\Http\Controllers\Api\NaijaKitchen\FeedbackController as NaijaKitchenFeedbackController;
use App\Http\Controllers\Api\NaijaKitchen\PhotoController as NaijaKitchenPhotoController;
use App\Http\Controllers\Api\NaijaKitchen\PlayPurchaseController as NaijaKitchenPlayPurchaseController;
use App\Http\Controllers\Api\NaijaKitchen\RecipeController as NaijaKitchenRecipeController;
use App\Http\Controllers\Api\NaijaKitchen\ShareController as NaijaKitchenShareController;
use App\Http\Controllers\Api\ResultPinController;
use App\Http\Controllers\Api\ResultVerificationController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\PublicPaygoVerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public API documentation route
Route::get('/', function () {
    return response()->json([
        'name' => 'EaseVerifier API',
        'version' => '1.0.0',
        'documentation' => url('/customer/api/documentation'),
    ]);
});

Route::match(['get', 'post'], 'paygo/{publicSlug}/verify/{nin?}', [PublicPaygoVerificationController::class, 'verify']);
Route::get('paygo/results/{reference}', [PublicPaygoVerificationController::class, 'pullResult'])->middleware('throttle:30,1');

// Open blog API for third parties (read-only, published posts only)
Route::prefix('v1/blog')->middleware('throttle:public-blog')->group(function () {
    Route::get('posts', [PublicBlogController::class, 'index']);
    Route::get('posts/{slug}', [PublicBlogController::class, 'show'])->where('slug', '[A-Za-z0-9\-]+');
    Route::get('categories', [PublicBlogController::class, 'categories']);
});

// AshMirror mobile app
Route::get('ash-mirror/v1/config', AshMirrorConfigController::class)->middleware('throttle:ash-mirror');

// Naija Kitchen mobile app
Route::prefix('naija-kitchen/v1')->middleware('throttle:naija-kitchen')->group(function () {
    Route::post('auth/google', [NaijaKitchenAuthController::class, 'google']);
    Route::get('recipes', [NaijaKitchenRecipeController::class, 'index']);
    Route::get('catalogue', NaijaKitchenCatalogueController::class);
    Route::delete('devices', [NaijaKitchenDeviceController::class, 'destroy']);
    Route::get('photos/{file}', NaijaKitchenPhotoController::class)->where('file', '[a-z0-9]{1,10}-[a-z0-9]{8}(-s)?\\.webp');

    Route::middleware('naija-kitchen.auth')->group(function () {
        Route::get('me', [NaijaKitchenAuthController::class, 'show']);
        Route::delete('me', [NaijaKitchenAuthController::class, 'destroy']);
        Route::post('auth/logout', [NaijaKitchenAuthController::class, 'logout']);
        Route::put('recipes/{recipeId}/reaction', [NaijaKitchenRecipeController::class, 'react'])->where('recipeId', '[rb]\d{1,6}');
        Route::post('events', [NaijaKitchenEventController::class, 'store']);
        Route::put('devices', [NaijaKitchenDeviceController::class, 'store']);
        Route::post('feedback', [NaijaKitchenFeedbackController::class, 'store']);
        Route::post('codes', [NaijaKitchenCheckoutController::class, 'useCode'])->middleware('throttle:naija-kitchen-codes');
        Route::post('checkout', [NaijaKitchenCheckoutController::class, 'store'])->middleware('throttle:naija-kitchen-codes');
        Route::get('payments/{payment:reference}', [NaijaKitchenCheckoutController::class, 'show']);
        Route::post('play/purchases', [NaijaKitchenPlayPurchaseController::class, 'store']);
        Route::get('shares', [NaijaKitchenShareController::class, 'index']);
        Route::post('shares/join', [NaijaKitchenShareController::class, 'redeem'])->middleware('throttle:naija-kitchen-codes');
        Route::post('shares/{kind}', [NaijaKitchenShareController::class, 'start'])->whereIn('kind', ['plan', 'list']);
        Route::put('shares/{board}', [NaijaKitchenShareController::class, 'update'])->whereNumber('board');
        Route::delete('shares/{board}', [NaijaKitchenShareController::class, 'destroy'])->whereNumber('board');
        Route::post('shares/{board}/code', [NaijaKitchenShareController::class, 'code'])->whereNumber('board');
        Route::post('shares/{board}/members', [NaijaKitchenShareController::class, 'addMember'])->whereNumber('board')->middleware('throttle:naija-kitchen-codes');
        Route::delete('shares/{board}/leave', [NaijaKitchenShareController::class, 'leave'])->whereNumber('board');
        Route::delete('shares/{board}/members/{member}', [NaijaKitchenShareController::class, 'removeMember'])->whereNumber(['board', 'member']);
    });
});

// Protected API Routes (API Key authentication)
Route::middleware('api.auth')->prefix('v1')->group(function () {
    // Result verification endpoints
    Route::get('results/waec/form', [ResultVerificationController::class, 'form'])->defaults('board', 'waec');
    Route::post('results/waec/fetch', [ResultVerificationController::class, 'fetch'])->defaults('board', 'waec');
    Route::get('results/neco/form', [ResultVerificationController::class, 'form'])->defaults('board', 'neco');
    Route::post('results/neco/fetch', [ResultVerificationController::class, 'fetch'])->defaults('board', 'neco');
    Route::get('results/nbais/form', [ResultVerificationController::class, 'form'])->defaults('board', 'nbais');
    Route::get('results/nbais/schools', [ResultVerificationController::class, 'nbaisSchools']);
    Route::post('results/nbais/fetch', [ResultVerificationController::class, 'fetch'])->defaults('board', 'nbais');
    Route::get('results/nabteb/form', [ResultVerificationController::class, 'form'])->defaults('board', 'nabteb');
    Route::post('results/nabteb/fetch', [ResultVerificationController::class, 'fetch'])->defaults('board', 'nabteb');

    // Result PIN endpoints
    Route::get('result-pins/products', [ResultPinController::class, 'products']);
    Route::post('result-pins/purchase', [ResultPinController::class, 'purchase']);

    // Verification endpoints
    Route::post('verify/nin', [VerificationController::class, 'verifyNin']);
    Route::post('verify/bvn', [VerificationController::class, 'verifyBvn']);
    Route::post('verify/{service}', [VerificationController::class, 'verify']);

    // Wallet
    Route::get('wallet/balance', [VerificationController::class, 'walletBalance']);

    // History
    Route::get('verifications', [VerificationController::class, 'history']);
    Route::get('verifications/{reference}', [VerificationController::class, 'showByReference']);

    // Services
    Route::get('services', [VerificationController::class, 'services']);
});
