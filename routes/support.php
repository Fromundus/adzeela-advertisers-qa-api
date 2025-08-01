<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthSupportController;

Route::group(['prefix' => 'auth'], function () {
    Route::post('login', [AuthSupportController::class, 'login']);
    Route::post('register', [AuthSupportController::class, 'register']);
    Route::post('google', [AuthSupportController::class, 'googleAuth']);
    Route::post('forgot-password', [AuthSupportController::class, 'forgotPassword']);
});

Route::middleware(['auth:sanctum', 'frontend:support'])->group(function () {
    Route::get('/auth/user', [AuthController::class, 'user']);

    Route::group(['prefix' => 'user'], function () {
        Route::get('all', [\App\Http\Controllers\Support\UserController::class, 'index']);
        Route::get('show/{id}/subscriptions', [\App\Http\Controllers\Support\UserController::class, 'subscriptions']);
        Route::get('show/{id}/playlists', [\App\Http\Controllers\Support\UserController::class, 'playlists']);
        Route::get('show/{id}/tv-screens', [\App\Http\Controllers\Support\UserController::class, 'tvscreens']);
        Route::get('show/{id}', [\App\Http\Controllers\Support\UserController::class, 'show']);
        Route::post('update/{id}', [\App\Http\Controllers\Support\UserController::class, 'update']);
        Route::post('delete/{id}', [\App\Http\Controllers\Support\UserController::class, 'destroy']);
        Route::post('suspend/{id}', [\App\Http\Controllers\Support\UserController::class, 'suspend']);
        Route::delete('{id}', [\App\Http\Controllers\Support\UserController::class, 'destroy']);
    });

    Route::resource('tv-screens', \App\Http\Controllers\Support\TvScreensController::class);
    Route::group(['prefix' => 'tv-screens'], function () {
        Route::get('/{id}/ads', [\App\Http\Controllers\Support\TvScreensController::class, 'getAllAdsByTvScreen']);
    });

    Route::resource('playlists', \App\Http\Controllers\Support\PlaylistController::class);
    Route::group(['prefix' => 'playlists'], function () {
        Route::post('/{id}/approval', [\App\Http\Controllers\Support\PlaylistController::class, 'approval']);
    });
    
    Route::resource('schedules', \App\Http\Controllers\Support\ScheduleController::class);
    Route::group(['prefix' => 'schedules'], function () {
        Route::post('/{id}/approval', [\App\Http\Controllers\Support\ScheduleController::class, 'approval']);
    });

    Route::get('/medias', [\App\Http\Controllers\Support\MediaController::class, 'index']);
    Route::group(['prefix' => 'medias'], function () {
        Route::post('/{id}/approval', [\App\Http\Controllers\Support\MediaController::class, 'approval']);
    });

    Route::prefix('/files')->group(function () {
        Route::get('/', [\App\Http\Controllers\Support\FileController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Support\FileController::class, 'store']);
        Route::get('/{id}', [\App\Http\Controllers\Support\FileController::class, 'show']);
        Route::put('/{id}', [\App\Http\Controllers\Support\FileController::class, 'update']);
        Route::delete('/{id}', [\App\Http\Controllers\Support\FileController::class, 'destroy']);
        Route::get('/by-type/{type}', [\App\Http\Controllers\Support\FileController::class, 'get_file_by_type']);
        Route::post('/{id}/approval', [\App\Http\Controllers\Support\FileController::class, 'approval']);
    });
});