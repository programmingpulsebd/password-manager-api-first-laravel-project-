<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\UserPasswordController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');




Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);



Route::middleware('auth:sanctum')->group(function () {

    Route::controller(AuthController::class)->group(function () {
        Route::get('/profile', 'profile');
        Route::post('/update-profile', 'updateProfile');
           Route::post('/change-password', 'changePassword');
        
    });

    Route::controller(UserPasswordController::class)->group(function () {

        Route::post('/create-password', 'create');
        Route::get('/password', 'password');

        Route::post('/update-password/{id}', 'update');
        Route::post('/delete-password/{id}', 'delete');


     



    });
});
