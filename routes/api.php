<?php

use App\Http\Controllers\Api\V1\CommerceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['central', 'auth:sanctum', 'throttle:60,1'])->prefix('v1/stores/{store:id}')->group(function () {
    Route::get('/products', [CommerceController::class, 'products']);
    Route::get('/orders', [CommerceController::class, 'orders']);
});
