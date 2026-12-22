<?php

use App\Http\Controllers\MaterialDownloadController;
use App\Http\Middleware\ResolveTenantContext;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', ResolveTenantContext::class])
    ->get('/admin/materials/{material}/download', MaterialDownloadController::class)
    ->name('materials.download');

Route::post('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 404);

    session(['locale' => $locale]);

    return back();
})->name('locale.switch');
