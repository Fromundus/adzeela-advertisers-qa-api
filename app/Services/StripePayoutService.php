<?php

namespace App\Services;

use App\Models\User;
use Stripe\StripeClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class StripePayoutService
{
    protected $stripe;
    protected $transactionService;
    protected $userBalanceService;


    public function __construct(TransactionService $transactionService, UserBalanceService $userBalanceService)
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
        $this->transactionService = $transactionService;
        $this->userBalanceService = $userBalanceService;

    }

    public function createPayout(Request $request)
    {
        try {
            $user = User::find(Auth::id());
            // $this->transaction($request->amount, Str::uuid());

            $user_balance = $this->userBalanceService->showUserBalance();

            if ($user_balance && $user_balance->original && $user_balance->original->current_balance < $request->amount) {
                return response()->json(['error' => 'You have insufficient balance.'], 400);
                
            }


            $externalAccounts = $this->stripe->accounts->allExternalAccounts(
                $user->stripe_connect_id
            );

            $transfer_amount = (double) $request->amount * 100;
            if (!empty($externalAccounts->data)) {
                // Transfer to the connected account
                $transfer = $this->stripe->transfers->create([
                    'amount' => $transfer_amount, // Amount to transfer in cents
                    'currency' => 'usd',
                    'destination' => $user->stripe_connect_id, // The ID of the connected account
                ]);

                if ($transfer) {
                    $bankAccountId = $externalAccounts->data[0]->id;

                    $payout = $this->stripe->payouts->create([
                        'amount' => $transfer_amount,
                        'currency' => 'usd',
                        'destination' => $bankAccountId, 
                    ], ['stripe_account' => $user->stripe_connect_id]);

                    if ($payout) {
                        $this->transaction($request->amount, $transfer->id);
                        $this->userBalanceService->deductToBalance($request->amount, Auth::id());
                    }
                    // return response()->json(['message' => 'Transfer to connected account successful'], 200);
                } else {
                    return response()->json(['error' => 'Failed to create transfer.'], 500);
                }
            } else {
                return response()->json(['error' => 'No bank account found for this connected account.'], 400);
            }

            // return response()->json($payout, 200);
            return response()->json(['message' => 'Payout request succesfull'], 200);

        } catch (\Exception $e) {
            // Handle error
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function transaction($amount, $payoutId)
    {
        $data = [
            'user_id' =>  Auth::id(), // Or Auth::id()
            'type' => 'withdrawal',
            'amount' => $amount,
            'status' => 'Pending',
            'transaction_id' => $payoutId,
            'details' => null,
        ];

        return $this->transactionService->createTransaction($data);
    }
}
