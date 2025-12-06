<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MessageController;

Route::middleware('api')->group(function () {
    Route::post('/messages', [MessageController::class, 'store']);
});
