<?php

namespace App\Services;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Stripe\StripeClient;

class StripeCustomerService
{
    protected $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    public function createCustomer(User $user)
    {
        try {
            $customer = $this->stripe->customers->create([
                'email' => $user->email, 
                'name' => $user->name, 
                // ... other Stripe customer parameters (address, phone, etc.)
                'metadata' => [
                    'user_id' => $user->id, 
                ],
            ]);

            return $customer;
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getCustomers()
    {

        try {
            $customers = $this->stripe->customers->all(['limit' => 10]);
            return response()->json($customers->data, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function getCustomerById($id)
    {

        try {
            $customer = $this->stripe->customers->retrieve($id);
            return response()->json($customer, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function getCustomerPaymentMethods($id)
    {
        $user = User::find(Auth::id());

        if($id === "null" || $id === null) {
            $id = $user->stripe_customer_id;
        }

        try {
            $customers = $this->stripe->paymentMethods->all([
                'customer' => $id,
                // 'type' => 'card'
            ]);

            return response()->json($customers->data, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
