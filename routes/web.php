<?php

use App\Http\Controllers\MaterialDownloadController;
use App\Http\Controllers\SubscriptionPaymentReceiptController;
use App\Http\Controllers\SubscriptionRequestReceiptController;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSubscriptionIsActive;
use App\Http\Middleware\ResolveTenantContext;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', ResolveTenantContext::class, EnsureSubscriptionIsActive::class.':deny'])
    ->get('/app/materials/{material}/download', MaterialDownloadController::class)
    ->name('materials.download');

Route::middleware(['auth', EnsurePlatformAdmin::class])
    ->get('/platform/receipts/{subscriptionPayment}/download', SubscriptionPaymentReceiptController::class)
    ->name('platform.receipts.download');

Route::middleware(['auth', EnsurePlatformAdmin::class])
    ->get('/platform/request-receipts/{subscriptionRequest}/download', SubscriptionRequestReceiptController::class)
    ->name('platform.request-receipts.download');

Route::post('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 404);

    session(['locale' => $locale]);

    return back();
})->name('locale.switch');
