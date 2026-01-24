<?php

use App\Http\Controllers\API\V1\AccountController;
use App\Http\Controllers\API\V1\SymbolController;
use App\Http\Controllers\API\V1\ChunkSettingController;
use App\Http\Controllers\API\V1\TradeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

Route::prefix('v1')->group(function () {
    Route::apiResource('account', AccountController::class);
    Route::apiResource('symbol', SymbolController::class);
    Route::apiResource('chunk-setting', ChunkSettingController::class);
    Route::apiResource('trade', TradeController::class);
});
