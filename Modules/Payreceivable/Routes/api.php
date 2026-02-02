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

Route::group(['prefix' => 'payreceivable', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    //payreceivable
    Route::get('', 'PayreceivableController@index');
    Route::post('store', 'PayreceivableController@store');
    Route::put('update', 'PayreceivableController@update');
    Route::delete('delete/{id}', 'PayreceivableController@destroy');
    Route::get('show/{id}', 'PayreceivableController@show');

    //payreceivable_transaction
    Route::get('transaction', 'PayreceivableTransactionController@index');
    Route::post('transaction/store', 'PayreceivableTransactionController@store');
    Route::put('transaction/update', 'PayreceivableTransactionController@update');
    Route::delete('transaction/delete/{id}', 'PayreceivableTransactionController@destroy');
});