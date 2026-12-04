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
    Route::crud('mileage-log', 'MileageLogCrudController');
    Route::post('mileage-log/calculate-distance', 'MileageLogCrudController@calculateDistance')->name('mileage.calculate');
    Route::get('reports/btw', 'ReportController@index')->name('reports.btw');
    Route::get('reports/btw/export', 'ReportController@exportCsv')->name('reports.btw.export');
    Route::post('mileage-log/calculate-distance', 'MileageLogCrudController@calculateDistance')->name('mileage.calculate');
}); // this should be the absolute last line of this file

/**
 * DO NOT ADD ANYTHING HERE.
 */
