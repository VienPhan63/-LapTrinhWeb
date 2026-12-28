<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;
use Modules\Sales\Http\Controllers\SalesFulfillmentController;

// Existing SAL-MF-01 practice flow remains available.
Route::redirect('/modules/sales', '/modules/sales/examples')
    ->middleware(['auth', 'can:access Sales'])->name('modules.sales.index');
ExampleRoutes::register('Sales', 'sales');

// SAL-MF-02 / SAL-MF-03 production-shaped workflow endpoints.
Route::prefix('modules/sales/fulfillment')->name('modules.sales.fulfillment.')
    ->middleware(['auth', 'can:access Sales'])
    ->group(function () {
        Route::get('/', [SalesFulfillmentController::class, 'index'])->name('index');
        Route::post('/quotes/{quote}/convert', [SalesFulfillmentController::class, 'convert'])->whereNumber('quote')->name('quotes.convert');
        Route::get('/orders/{order}', [SalesFulfillmentController::class, 'showOrder'])->whereNumber('order')->name('orders.show');
        Route::post('/orders/{order}/retry-reservation', [SalesFulfillmentController::class, 'retryReservation'])->whereNumber('order')->name('orders.retry_reservation');
        Route::post('/orders/{order}/deliveries', [SalesFulfillmentController::class, 'createDelivery'])->whereNumber('order')->name('deliveries.store');
        Route::post('/orders/{order}/deliveries/{delivery}/retry', [SalesFulfillmentController::class, 'retryDelivery'])->whereNumber(['order', 'delivery'])->name('deliveries.retry');
    });
