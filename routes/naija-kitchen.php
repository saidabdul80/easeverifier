<?php

use App\Http\Controllers\NaijaKitchenPagesController;
use Illuminate\Support\Facades\Route;

/*
| Naija Kitchen's public pages: the privacy policy, terms and account deletion that Google Play links to.
*/
Route::prefix('naija-kitchen')->name('naija-kitchen.')->middleware('throttle:60,1')->group(function () {
    Route::get('privacy', [NaijaKitchenPagesController::class, 'privacy'])->name('privacy');
    Route::get('terms', [NaijaKitchenPagesController::class, 'terms'])->name('terms');
    Route::get('delete-account', [NaijaKitchenPagesController::class, 'deleteAccount'])->name('delete-account');
    Route::post('delete-account', [NaijaKitchenPagesController::class, 'destroyAccount'])->middleware('throttle:10,1')->name('delete-account.destroy');
});
