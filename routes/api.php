<?php

use App\Http\Controllers\Api\MinerController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [TokenController::class, 'store'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/miners', [MinerController::class, 'index']);

    // Same policy, FormRequest, limiter and action as the web route.
    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->middleware(['can:update,miner', 'throttle:pool-update']);
});
