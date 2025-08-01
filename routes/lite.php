<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Lite\AuthLiteController;
use App\Http\Controllers\Lite\ImageController;
use App\Http\Controllers\Lite\MediaLiteController;
use App\Http\Controllers\Lite\ScheduleSlotsLiteController;
use App\Http\Controllers\Lite\TvScreenLiteController;
use App\Http\Controllers\Lite\TvScreenLocationController;
use App\Http\Controllers\Lite\UserLiteController;
use App\Http\Controllers\StripeConnectController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TvScreenController;
use App\Http\Controllers\UserBalanceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'auth'], function () {
    Route::post('login-lite', [AuthLiteController::class, 'loginLite']);
    Route::post('register-lite', [AuthLiteController::class, 'registerLite']);
});

Route::middleware(['auth:sanctum', 'frontend:lite'])->group(function () {

    Route::get('/auth/user', [AuthLiteController::class, 'user']);

    Route::prefix('/user')->group(function () {
        Route::post('/change-pw', [UserLiteController::class, 'changePw']);
        Route::post('/{id}', [UserLiteController::class, 'updateLite']);

        Route::get('/account/balance', [UserBalanceController::class, 'showUserBalance']);
    });

    Route::get('/user-transactions/{type}', [TransactionController::class, 'getTransactionsByUser']);

    Route::prefix('/tvscreen')->group(callback: function () {
        Route::post('/', [TvScreenLiteController::class, 'store']);
        Route::post('/register/{id}', [TvScreenController::class, 'registerTv']);
        Route::get('/{id}', [TvScreenLiteController::class, 'show']);
        Route::get('/{id}/ads', [TvScreenLiteController::class, 'getAllAdsByTvScreen']);
        Route::put('/{id}', [TvScreenLiteController::class, 'update']);
        Route::delete('/{id}', [TvScreenLiteController::class, 'destroy']);
    });

    Route::get('/tvscreens', [TvScreenLiteController::class, 'index']);
    Route::get('/tvscreens/tv-calendar', [TvScreenLiteController::class, 'listTimeSlotsWithAdsByTv']);

    Route::prefix('analytics')->group(function () {
        Route::get('/total-earnings', [UserController::class, 'get_earnings']);
        Route::get('/devices/{option?}', [TvScreenController::class, 'get_devices_analytics']);
    });

    Route::prefix('/stripe')->group(function () {
        Route::post('/connect', [StripeConnectController::class, 'createConnectAccount']);
        Route::post('/connect/update', [StripeConnectController::class, 'updateConnectAccount']);
        Route::get('/connect-status', [StripeConnectController::class, 'checkConnectionStatus']);
    });

});

Route::get('/image/{path}', [ImageController::class, 'show'])->where('path', '.*');

Route::get('/public-tv/{uuid}', [TvScreenLiteController::class, 'getTvScreenDetails']);

Route::get('/playlist-media/{tv_id}/{device_id}', [MediaLiteController::class, 'showPlaylistMedia']);

Route::post('/get_files_via_media/{owner_id}', [MediaLiteController::class, 'get_files_via_media']);

Route::get('/get_scheduled_slots_current_time/{owner_id}', [ScheduleSlotsLiteController::class, 'get_scheduled_slots_current_time']);

Route::post('/store-tv-screen-location', [TvScreenLocationController::class, 'store']);

Route::get('/test-endpoint', function () {
    return response()->json(['success' => true, 'message' => 'Test endpoint hit']);
});
