<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;
use Modules\Sales\Http\Controllers\{ChangeRequestController, InvoiceRequestController, SalesOrderController};

Route::redirect('/modules/sales', '/modules/sales/examples')
    ->middleware(['auth', 'can:access Sales'])->name('modules.sales.index');
ExampleRoutes::register('Sales', 'sales');

Route::prefix('modules/sales')->name('sales.')->middleware(['auth', 'can:access Sales'])->group(function () {
    Route::get('/orders', [SalesOrderController::class, 'index'])->name('orders');
    Route::get('/orders/{order}', [SalesOrderController::class, 'show'])->whereNumber('order')->name('orders.show');

    // SAL-MF-04
    Route::get('/invoice-requests', [InvoiceRequestController::class, 'index'])->name('invoice-requests.index');
    Route::post('/invoice-requests', [InvoiceRequestController::class, 'store'])->name('invoice-requests.store');
    Route::post('/invoice-requests/{invoice}/{action}', [InvoiceRequestController::class, 'action'])
        ->whereNumber('invoice')->whereIn('action', ['retry', 'void', 'paid'])->name('invoice-requests.action');

    // SAL-MF-05
    Route::get('/change-requests', [ChangeRequestController::class, 'index'])->name('change-requests.index');
    Route::post('/change-requests', [ChangeRequestController::class, 'store'])->name('change-requests.store');
    Route::post('/change-requests/{change}/{action}', [ChangeRequestController::class, 'action'])
        ->whereNumber('change')->whereIn('action', ['approve', 'reject', 'release'])->name('change-requests.action');
});
