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
