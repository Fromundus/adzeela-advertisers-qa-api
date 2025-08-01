<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Stripe\StripeClient;

class StripeConnectService
{
    protected $stripe;


    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    public function createConnectAccount()
    {
        try {

            $user = User::find(Auth::id());
            if (!$user) {
                throw new \Exception('Unauthorized');
            }

            if ($user->stripe_connect_id) {
                $account = $this->stripe->accounts->retrieve($user->stripe_connect_id);

                if ($account->details_submitted) {
                    return ['message' => 'Account already connected', 'connected' => true];
                } else {
                    $accountLink = $this->stripe->accountLinks->create([
                        'account' => $account->id,
                        'refresh_url' => config('app.web_url').'/digital-signage/payouts',
                        'return_url' => config('app.web_url').'/digital-signage/payouts',
                        'type' => 'account_onboarding',
                    ]);
                    return ['accountLink' => $accountLink];
                }
            }

            $account = $this->stripe->accounts->create([
                'type' => 'express',
                'business_profile' => [
                    'name' => $user->name,
                ],
            ]);

            $accountLink = $this->stripe->accountLinks->create([
                'account' => $account->id,
                'refresh_url' => config('app.web_url').'/digital-signage/payouts',
                'return_url' => config('app.web_url').'/digital-signage/payouts', 
                'type' => 'account_onboarding',
            ]);

            $user->stripe_connect_id = $account->id;
            $user->save();

            return ['accountLink' => $accountLink];
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function updateConnectAccount()
    {
        try {
            $user = User::find(Auth::id());
            if (!$user) {
                throw new \Exception('Unauthorized');
            }

            if (!$user->stripe_connect_id) {
                return ['message' => 'Please connect a Stripe account first.', 'connected' => false];
            }

            $account = $this->stripe->accounts->retrieve($user->stripe_connect_id);

            $accountLink = $this->stripe->accountLinks->create([
                'account' => $account->id,
                'refresh_url' => config('app.web_url').'/digital-signage/payouts',
                'return_url' => config('app.web_url').'/digital-signage/payouts',
                'type' => 'account_onboarding',
            ]);

            return ['accountLink' => $accountLink];

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function handleStripeConnectReturn()
    {
        try {
            $user = User::find(Auth::id());

            if (!$user) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }

            $accountId = Session::pull('stripe_connect_account_id');
            if (!$accountId) {
                return response()->json(['error' => 'Invalid Stripe Connect return.'], 400);
            }

            $account = $this->stripe->accounts->retrieve($accountId);

            if ($account->details_submitted) {
                $user->stripe_connect_id = $account->id;
                $user->save();

                return response()->json(['success' => 'Account connected'], 200);
            } else {
                return response()->json(['error' => 'Please complete the bank account connection process.'], 400);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500); 
        }
    }


    public function checkConnectionStatus()
    {
        try {

            $user = Auth::user();
            if (!$user) {
                throw new \Exception('Unauthorized');
            }

            $account = $this->stripe->accounts->retrieve($user->stripe_connect_id);

            $isConnected = (bool) $account->details_submitted;    

            return ['isConnected' => $isConnected];
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    //TODO
    public function refreshAccountLink()
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return redirect('/login')->with('error', 'Unauthorized');
            }

            $accountId = $user->stripe_connect_id;

            if (!$accountId) {
                return redirect('/connect-account')->with('error', 'No connected account found.'); 
            }

            $accountLink = $this->stripe->accountLinks->create([
                'account' => $accountId,
                'refresh_url' => url('/api/stripe/reauth'),
                'return_url' => url('/stripe/connect/return'),
                'type' => 'account_onboarding',
            ]);

            return redirect($accountLink->url); 

        } catch (\Exception $e) {
            return redirect('/connect-account')->with('error', $e->getMessage()); // Or JSON response
        }
    }
}
