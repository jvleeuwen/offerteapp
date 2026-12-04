<?php

use Illuminate\Support\Facades\Route;

// --------------------------
// Custom Backpack Routes
// --------------------------
// This route file is loaded automatically by Backpack\CRUD.
// Routes you generate using Backpack\Generators will be placed here.

Route::group([
    'prefix' => config('backpack.base.route_prefix', 'admin'),
    'middleware' => array_merge(
        (array) config('backpack.base.web_middleware', 'web'),
        (array) config('backpack.base.middleware_key', 'admin')
    ),
    'namespace' => 'App\Http\Controllers\Admin',
], function () { // custom admin routes
    Route::crud('user', 'UserCrudController');
    Route::crud('customer', 'CustomerCrudController');
    Route::crud('quote', 'QuoteCrudController');
    Route::crud('organisation', 'OrganisationCrudController');
    Route::crud('product', 'ProductCrudController');
    Route::get('quote/{id}/pdf', 'QuoteCrudController@downloadPdf')->name('quote.pdf');
    Route::crud('order', 'OrderCrudController');
    Route::get('quote/{id}/convert-to-order', 'QuoteCrudController@convertToOrder')->name('quote.convert');

}); // this should be the absolute last line of this file

/**
 * DO NOT ADD ANYTHING HERE.
 */
