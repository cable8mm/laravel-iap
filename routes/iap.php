<?php

declare(strict_types=1);

use Cable8mm\LaravelIap\Http\Controllers\SubmitPurchaseController;
use Cable8mm\LaravelIap\Http\Middleware\RespondWithJson;
use Illuminate\Support\Facades\Route;

Route::prefix(config('iap.routes.prefix'))->group(function (): void {
    Route::post('purchases', SubmitPurchaseController::class)
        ->middleware([RespondWithJson::class, ...config('iap.routes.purchase_middleware')])
        ->name('iap.purchases.store');
});
