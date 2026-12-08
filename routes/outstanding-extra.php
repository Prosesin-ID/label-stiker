
<?php

use App\Http\Controllers\OutstandingDoController;
use App\Http\Controllers\OutstandingPartController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| OUTSTANDING PARTS — SUPPLY HISTORY
|--------------------------------------------------------------------------
*/

Route::middleware('permission:inventory.manage')
    ->group(function () {

        Route::post(
            '/outstanding-parts/{outstandingPart}/fulfillments',
            [
                OutstandingPartController::class,
                'storeFulfillment',
            ]
        )->name('outstanding-parts.fulfillments.store');

        /*
        |--------------------------------------------------------------------------
        | OUTSTANDING DELIVERY ORDER
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/outstanding-dos',
            [
                OutstandingDoController::class,
                'index',
            ]
        )->name('outstanding-dos.index');

        Route::get(
            '/outstanding-dos/{deliveryOrder}',
            [
                OutstandingDoController::class,
                'show',
            ]
        )->name('outstanding-dos.show');

        Route::post(
            '/outstanding-dos/{deliveryOrder}/tracking',
            [
                OutstandingDoController::class,
                'update',
            ]
        )->name('outstanding-dos.update');
    });
