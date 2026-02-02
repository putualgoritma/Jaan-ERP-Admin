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

Route::group(['prefix' => 'capital', 'namespace' => 'Api'], function () {
    //user
    Route::post('user-register', 'UsersController@register');
    Route::post('user-login', 'UsersController@login');
});

Route::group(['prefix' => 'capital', 'middleware' => 'auth:api', 'namespace' => 'Api'], function () {
    //capital
    Route::get('', 'CapitalController@index');
    Route::post('store', 'CapitalController@store');
    Route::put('update', 'CapitalController@update');

    //user
    Route::get('user', 'UsersController@index');
    Route::get('user/{id}', 'UsersController@show');
    Route::put('user-update', 'UsersController@update');
    Route::put('user-update-profile', 'UsersController@updateProfile');
    Route::patch('user-registered', 'UsersController@registered');
    Route::patch('user-activate', 'UsersController@activate');
    Route::patch('user-activated', 'UsersController@activated');

    //request
    Route::get('request', 'RequestsController@index');
    Route::patch('request-patch', 'RequestsController@patch');

    //test
    Route::post('test', 'CapitalController@test');
});