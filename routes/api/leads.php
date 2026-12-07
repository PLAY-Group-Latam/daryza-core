<?php

use App\Http\Api\v1\Controllers\Leads\ClaimApiController;
use App\Http\Api\v1\Controllers\Leads\ContactApiController;
use App\Http\Api\v1\Controllers\Leads\AboutUsApiController;
use App\Http\Api\v1\Controllers\Leads\JobsApiController;
use App\Http\Api\v1\Controllers\Leads\NewsLetterApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('claims')->group(function () {
    Route::post('items', [ClaimApiController::class, 'store'])->middleware(['throttle:public-forms', 'turnstile']);
});

Route::prefix('contacts')->group(function () {
    Route::post('items', [ContactApiController::class, 'store'])->middleware(['throttle:public-forms', 'turnstile']);
});

Route::prefix('about-us')->group(function (){
    Route::post('items',[AboutUsApiController::class, 'store'])->middleware(['throttle:public-forms', 'turnstile']);
});

Route::prefix('jobs')->group(function (){
    Route::post('items',[JobsApiController::class, 'store'])->middleware(['throttle:public-forms', 'turnstile']);
});

Route::prefix('newsletter')->group(function () {
    Route::post('subscribe', [NewsLetterApiController::class, 'subscribe'])->middleware(['throttle:public-forms', 'turnstile']);

});