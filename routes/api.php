<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LinkController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\OrderSummaryController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\TvScreenController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ScheduleSlotsController;
use App\Http\Controllers\StripeConnectController;
use App\Http\Controllers\StripeCustomerController;
use App\Http\Controllers\StripeInvoiceController;
use App\Http\Controllers\StripePaymentController;
use App\Http\Controllers\StripePayoutController;
use App\Http\Controllers\StripePlansController;
use App\Http\Controllers\StripeSubscriptionController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserBalanceController;
use App\Http\Controllers\WebhookController;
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

Route::group(['prefix' => 'auth'], function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
    Route::post('google', [AuthController::class, 'googleAuth']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);

});

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });


Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('/country')->group(function () {
        Route::get('/', [CountryController::class, 'getAllCountries']);
        Route::get('/state/{country_id}', [CountryController::class, 'getStatesByCountry']);
        Route::get('/state/city/{state_id}', [CountryController::class, 'getCitiesByState']);
    });

    Route::prefix('/links')->group(function () {
        Route::get('/search', [LinkController::class, 'index']);
        Route::post('/', [LinkController::class, 'store']);
        Route::get('/{id}', [LinkController::class, 'getLinkById']);
        Route::put('/{id}', [LinkController::class, 'update']);
        Route::delete('/{id}', [LinkController::class, 'destroy']);
    });
});

Route::middleware(['auth:sanctum', 'frontend:web'])->group(function () {

    Route::get('/auth/user', [AuthController::class, 'user']);

    Route::get('/users', [UserController::class, 'index']);

    Route::prefix('/user')->group(function () {
        Route::get('/get-userid', [UserController::class, 'getCurrentUserId']);
        Route::post('/change-pw', [UserController::class, 'changePw']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('/{id}', [UserController::class, 'show']);
        Route::get('/{email}/permissions', [UserController::class, 'permissions']);
        Route::post('/sendInvite', [UserController::class, 'sendInvite']);
        Route::put('/{id}', [UserController::class, 'update']);
        Route::delete('/{id}', [UserController::class, 'destroy']);
        Route::get('/search', [UserController::class, 'search']);

        Route::get('/user-invite/logs', [UserController::class, 'getUserLogInvites']);

        Route::get('/account/balance', [UserBalanceController::class, 'showUserBalance']);
    });

    Route::get('/user-transactions/{type}', [TransactionController::class, 'getTransactionsByUser']);


    Route::prefix('/tvscreen')->group(function () {
        Route::post('/', [TvScreenController::class, 'store']);
        Route::post('/register/{id}', [TvScreenController::class, 'registerTv']);
        Route::get('/{id}', [TvScreenController::class, 'show']);
        Route::get('/{id}/ads', [TvScreenController::class, 'getAllAdsByTvScreen']);
        Route::get('/filter/location', [TvScreenController::class, 'getTvByLocation']);
        Route::get('/filter/timezone', [TvScreenController::class, 'getTvByTimezone']);
        Route::get('/filter/source', [TvScreenController::class, 'getTvBySource']);


        Route::put('/{id}', [TvScreenController::class, 'update']);
        Route::delete('/{id}', [TvScreenController::class, 'destroy']);
    });

    Route::prefix('search')->group(function () {
        Route::get('/tvscreen', [TvScreenController::class, 'search']);
    });

    // Route::prefix('/payment')->group(function () {
    //     Route::post('/', [PaymentController::class, 'store']);
    //     Route::get('/{id}', [PaymentController::class, 'show']);
    //     Route::put('/{id}', [PaymentController::class, 'update']);
    //     Route::delete('/{id}', [PaymentController::class, 'destroy']);
    // });

    Route::get('/tvscreens', [TvScreenController::class, 'index']);
    Route::get('/tvscreens/scheduled', [TvScreenController::class, 'getScheduledTVScreens']);
    Route::get('/tvscreens/tv-calendar', [TvScreenController::class, 'listTimeSlotsWithAdsByTv']);
    Route::get('/tvscreens/available', [TvScreenController::class, 'getAvailableTvScreens']);
    Route::get('/tvscreens-all', [TvScreenController::class, 'showAllTvScreens']);

    Route::get('/medias', [MediaController::class, 'index']);
    Route::prefix('/media')->group(function () {
        Route::post('/', [MediaController::class, 'store']);
        Route::get('/{id}', [MediaController::class, 'show']);
        Route::put('/{id}', [MediaController::class, 'update']);
        Route::patch('/{id}', [MediaController::class, 'addFiles']);
        Route::delete('/{id}', [MediaController::class, 'destroy']);
        Route::delete('/file/{id}', [MediaController::class, 'removeFile']);
    });

    Route::get('/playlists', [PlaylistController::class, 'index']);
    Route::prefix('/playlist')->group(function () {
        Route::post('/', [PlaylistController::class, 'store']);
        Route::get('/{id}', [PlaylistController::class, 'show']);
        Route::put('/{id}', [PlaylistController::class, 'update']);
        // Route::put('/{id}/add-files', [PlaylistController::class, 'updatePlaylistFiles']);

        Route::delete('/{id}', [PlaylistController::class, 'destroy']);
    });

    Route::prefix('/files')->group(function () {
        Route::get('/', [FileController::class, 'index']);
        Route::post('/', [FileController::class, 'store']);
        Route::get('/{id}', [FileController::class, 'show']);
        Route::put('/{id}', [FileController::class, 'update']);
        Route::delete('/{id}', [FileController::class, 'destroy']);
        Route::get('/by-type/{type}', [FileController::class, 'get_file_by_type']);
        Route::get('/by/file-type', [FileController::class, 'get_file_by_file_type']);
    });

    Route::prefix('/scheduled-slots')->group(function () {
        Route::get('/', [ScheduleSlotsController::class, 'index']);
        Route::post('/', [ScheduleSlotsController::class, 'store']);
        Route::get('/tv-screens', [ScheduleSlotsController::class, 'tvScreens']);
        Route::get('/{id}', [ScheduleSlotsController::class, 'show']);
        Route::put('/{id}', [ScheduleSlotsController::class, 'update']);
        Route::delete('/{id}', [ScheduleSlotsController::class, 'destroy']);
        Route::get('/get/timeslots', [ScheduleSlotsController::class, 'getScheduleTimeSlots']);
    });

    Route::prefix('/order-summary')->group(function () {
        Route::get('/', [OrderSummaryController::class, 'index']);
        Route::get('/{id}', [OrderSummaryController::class, 'show']);
        // Route::put('/{id}', [OrderSummaryController::class, 'update']);
        Route::delete('/{id}', [OrderSummaryController::class, 'destroy']);
    });

    Route::prefix('/subscription-plan')->group(function () {
        Route::get('/', [SubscriptionPlanController::class, 'getSubscriptionPlan']);
    });

    Route::prefix('/stripe')->group(function () {

        //stripe customers
        Route::get('/customers', [StripeCustomerController::class, 'getCustomers']);
        Route::get('/customer/{id}', [StripeCustomerController::class, 'getCustomerById']);

        Route::get('/customer/{id}/payment-methods', [StripeCustomerController::class, 'getCustomerPaymentMethods']);
        Route::get('/customer/{id}/subscription', [StripeSubscriptionController::class, 'getCustomerSubscription']);
        Route::get('/customer/{id}/subscription-expiry', [StripeSubscriptionController::class, 'daysUntilSubscriptionExpiry']);


        //stripe payment intents
        Route::get('/payment-intents', [StripePaymentController::class, 'getPaymentIntents']);
        Route::post('/payment-intent', [StripePaymentController::class, 'createPaymentIntent']);
        Route::post('/subscriptions-payment-intent', [StripePaymentController::class, 'createPaymentIntentForSubscription']);

        //stripe payment methods
        Route::get('/{stripe_customer_id}/payment-methods', [StripePaymentController::class, 'getPaymentMethods']);
        Route::post('/payment-method', [StripePaymentController::class, 'createPaymentMethod']);
        Route::post('/update-payment-method', [StripePaymentController::class, 'updateDefaultPaymentMethod']);


        //stripe subscriptions
        Route::get('/subscriptions', [StripeSubscriptionController::class, 'getSubscriptions']);
        Route::post('/subscriptions', [StripeSubscriptionController::class, 'createSubscription']);
        Route::post('/subscription-cancel', [StripeSubscriptionController::class, 'cancelSubscription']);


        // stripe plans
        Route::get('/plans', [StripePlansController::class, 'getPlans']);
        Route::get('/plan/{id}', [StripePlansController::class, 'getPlanById']);

        // stripe invoices
        Route::get('/invoices/{customerId}', [StripeInvoiceController::class, 'getInvoice']);
        Route::post('/invoice/payment-intent', [StripeInvoiceController::class, 'payInvoice']);

        // stripe payout
        Route::post('/payout', [StripePayoutController::class, 'createPayout']);

        // stripe account connect
        Route::post('/connect', [StripeConnectController::class, 'createConnectAccount']);
        Route::post('/connect/update', [StripeConnectController::class, 'updateConnectAccount']);
        Route::get('/connect-status', [StripeConnectController::class, 'checkConnectionStatus']);
        Route::get('/connect-return', [StripeConnectController::class, 'handleStripeConnectReturn']);
        Route::get('/reauth', [StripeConnectController::class, 'refreshAccountLink']);


        // stripe account balance
        Route::get('/account-balance', [UserBalanceController::class, 'showStripeUserBalance']);
    });

    Route::prefix('analytics')->group(function () {
        Route::get('/media/{option?}', [FileController::class, 'get_analytics']);
        Route::get('/locations', [TvScreenController::class, 'get_analytics']);
        Route::get('/users', [UserController::class, 'get_analytics']);
        Route::get('/total-earnings', [UserController::class, 'get_earnings']);
        Route::get('/devices/{option?}', [TvScreenController::class, 'get_devices_analytics']);
    });

    Route::prefix('graphs')->group(function () {
        Route::get('/locations/{option?}', [TvScreenController::class, 'getLocationGraph']);
    });
});
Route::get('/get_scheduled_slots_current_time', [ScheduleSlotsController::class, 'get_scheduled_slots_current_time']);
Route::post('/get_files_via_media', [ScheduleSlotsController::class, 'get_files_via_media']);
// for UI to get public files
Route::get('/playlist-media/{id}/{tv_id}/{device_id}', [PlaylistController::class, 'showPlaylistMedia']);

Route::post('/update-tv-status', [PlaylistController::class, 'updateTvScreenStatus']);

Route::get('/file/{id}', [MediaController::class, 'get_public_file']);

Route::get('/public-tv/{uuid}', [TvScreenController::class, 'getTvScreenDetails']);

Route::get('/test-endpoint', function () {
    return response()->json(['success' => true, 'message' => 'Test endpoint hit']);
});

Route::post('/stripe/webhook', [WebhookController::class, 'handleStripeWebhook']);

Route::post('/subscription-payment-reminder', [StripeSubscriptionController::class, 'subscriptionPaymentReminder']);
Route::put('/update-expired-subscription', [StripeSubscriptionController::class, 'updateExpiredSubscriptionOfUser']);