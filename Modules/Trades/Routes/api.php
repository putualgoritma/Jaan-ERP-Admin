<?php

use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::group(['prefix' => 'transaction', 'namespace' => 'Api'], function () {
    //user
    Route::post('/store-shopify', 'TransactionsController@storeShopify');
});

Route::group(['prefix' => 'product', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    //user
    Route::get('/', 'ProductsController@index');
    Route::post('/store', 'ProductsController@store');
    Route::post('/update', 'ProductsController@update');
    Route::delete('/{id}/delete', 'ProductsController@destroy');
    Route::get('/get_unit', 'ProductsController@getUnit');
    Route::post('/unit_store', 'ProductsController@storeUnit');
    Route::get('/get_warehouse', 'ProductsController@getWarehouse');
    Route::get('/get-code', 'ProductsController@getCode');
    Route::post('/store-shopify', 'ProductsController@storeShopify');
});

Route::group(['prefix' => 'supplier', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    //user


    //test
    Route::get('/', 'SupplierController@index');
    Route::post('/store', 'SupplierController@store');
    Route::post('/update', 'SupplierController@update');
    Route::delete('/{id}/delete', 'SupplierController@destroy');
});

Route::group(['prefix' => 'warehouse', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    Route::get('/', 'WarehousesController@index');
    Route::post('/store', 'WarehousesController@store');
    Route::post('/update', 'WarehousesController@update');
    Route::delete('/{id}/delete', 'WarehousesController@destroy');
});

Route::group(['prefix' => 'unit', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    Route::get('/', 'UnitsController@index');
    Route::post('/store', 'UnitsController@store');
    Route::post('/update', 'UnitsController@update');
    Route::delete('/{id}/delete', 'UnitsController@destroy');
});

Route::group(['prefix' => 'product_unit', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    Route::get('/', 'ProductUnitsController@index');
    Route::post('/store', 'ProductUnitsController@store');
    Route::post('/update', 'ProductUnitsController@update');
    Route::delete('/{id}/delete', 'ProductUnitsController@destroy');
});

Route::group(['prefix' => 'product_qty_price', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    Route::get('/', 'ProductQtyPricesController@index');
    Route::post('/store', 'ProductQtyPricesController@store');
    Route::post('/update', 'ProductQtyPricesController@update');
    Route::delete('/{id}/delete', 'ProductQtyPricesController@destroy');
});

Route::group(['prefix' => 'transaction', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    //user
    //test
    Route::get('/', 'TransactionsController@index');
    Route::get('/show/{id}', 'TransactionsController@show');
    Route::get('/get_product', 'TransactionsController@getProduct');
    Route::get('/get_product_production', 'TransactionsController@getProductProduction');
    Route::get('/get_supplier', 'TransactionsController@getSupplier');
    Route::get('/get_customer', 'TransactionsController@getCustomer');
    Route::get('/get_warehouse', 'TransactionsController@getWarehouse');
    Route::post('/store', 'TransactionsController@store');
    Route::post('/continue', 'TransactionsController@continue');
    Route::post('/production', 'TransactionsController@production');
    Route::post('/production/update', 'TransactionsController@productionUpdate');
    Route::post('/update', 'TransactionsController@update');
    Route::delete('/delete/{id}', 'TransactionsController@destroy');
    Route::get('/refillcontainer', 'RefillcontainersController@index');
});
