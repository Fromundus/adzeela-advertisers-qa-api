<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use App\Models\UserBalance;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Pusher\ApiErrorException;
use Stripe\StripeClient;

class UserBalanceService
{
    protected $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    public function updateOrCreate($amount, $userId)
    {
        try {
            // DB::beginTransaction();

            $balance = UserBalance::firstOrCreate(['user_id' => $userId]);
            $balance->current_balance += $amount;
            $balance->total_revenue += $amount;

            $balance->save();

            // DB::commit(); 

            return $balance; 

        } catch (Exception $e) {
            // DB::rollBack(); // Rollback if an error occurs

            // Log the exception for debugging (important!)
            logger()->error("Error creating new balance: " . $e->getMessage());

            // Optionally rethrow the exception or return a specific error response
            throw $e; // Or: return false; or: return ['error' => $e->getMessage()];
        }
    }

    public function deductToBalance($amount, $userId){
        try {
            // DB::beginTransaction();

            $balance = UserBalance::where('user_id', $userId)->first();
            $balance->current_balance -= $amount;
            $balance->save();

            // DB::commit(); 

            return $balance; 

        } catch (Exception $e) {
            // DB::rollBack(); // Rollback if an error occurs
            logger()->error("Error updating  balance: " . $e->getMessage());
            throw $e; // Or: return false; or: return ['error' => $e->getMessage()];
        }
    }

    public function showUserBalance()
    {
        try {
            $userBalance = UserBalance::where('user_id', Auth::id())->first();
            return response()->json($userBalance, 200);
        } catch (Exception $e) {
            throw $e; // Or: return false; or: return ['error' => $e->getMessage()];
        }
    }

    public function showStripeUserBalance()
    {
        try {
            $user = User::find(Auth::id());

            $connectedAccountId = $user->stripe_connect_id;

            // return 0 balance if not connected to stripe connect
            if(!$connectedAccountId) {
                return 0;
            }

            if ($connectedAccountId) { // Connected account balance
                $account = $this->stripe->balance->retrieve([], ['stripe_account' => $connectedAccountId]);;
                $availableBalance = $account->available[0];  // Get the first available balance object
                $pendingBalance = $account->pending[0];      // Get the first pending balance object
            } else { // Platform account balance
                $balance = $this->stripe->balance->retrieve();
                $availableBalance = $balance->available[0];
                $pendingBalance = $balance->pending[0];
            }


            return $availableBalance->amount / 100;
            // return [
            //     'available' => [
            //         'amount' => $availableBalance->amount,
            //         'currency' => $availableBalance->currency,
            //     ],
            //     'pending' => [
            //         'amount' => $pendingBalance->amount,
            //         'currency' => $pendingBalance->currency,
            //     ],
            // ];
        } catch (\Exception $e) {
            return $e; // Or throw the exception if you prefer
        }
    }
}