<?php

namespace App\Services;

use App\Models\User;
use Stripe\StripeClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StripePaymentService
{
    protected $stripe;
    protected $stripeCustomerService;

    public function __construct(StripeCustomerService $stripeCustomerService)
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
        $this->stripeCustomerService = $stripeCustomerService;
    }

    public function createPaymentIntent(array $data)
    {
        try {
            $paymentIntent = $this->stripe->paymentIntents->create($data);
            return response()->json($paymentIntent, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

    }

    public function retrievePaymentIntent(string $id)
    {
        try {
            //code...
           $paymentIntent = $this->stripe->paymentIntents->retrieve($id);
           return response()->json($paymentIntent, 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function getPaymentIntents()
    {
        try {
            $paymentIntents = $this->stripe->paymentIntents->all(['limit' => 10]);
            return response()->json($paymentIntents->data, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function getPaymentMethods($stripe_customer_id)
    {
        // $configId = config('services.stripe.pmc_id'); 

        try {
            // $paymentMethodConfigurations = $stripe->paymentMethodConfigurations->retrieve($configId); 
            // $paymentMethodDomains = $stripe->paymentMethodDomains->all(); 
            $paymentIntents = $this->stripe->paymentMethods->all([
                'customer' => $stripe_customer_id,
                'type' => 'card'
            ]);
            return response()->json($paymentIntents, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function createPaymentMethod(Request $request)
    {

        try {
            $user = User::find(Auth::id());

            $paymentMethod = $this->stripe->paymentMethods->create([
                'type' => $request->type,
                // 'card'=> [
                //     'number' => '4242424242424242',  // Test card number
                //     'exp_month'=> 12,               // Expiry month
                //     'exp_year'=> 34,                // Expiry year (use any future year)
                //     'cvc'=> '123',                  // CVC
                // ],
                'card' => [
                    'token' => $request->id,
                ],
            ]);

            // attach the payment method to a customer 
            if (!$request->stripe_customer_id) {
                if($user->stripe_customer_id) {
                    $customer = $this->stripe->customers->retrieve($user->stripe_customer_id); // customer id

                } else {
                    $customer = $this->stripeCustomerService->createCustomer($user);
                    $user->stripe_customer_id = $customer->id;
                    $user->save();
                }

            } else {
                $customer = $this->stripe->customers->retrieve($request->stripe_customer_id); // customer id
            }
            $custPaymentMethod = $this->stripe->paymentMethods->retrieve($paymentMethod->id); // payment method id
            $custPaymentMethod->attach(['customer' => $customer->id]);

            return response()->json([
                'status' => 'success',
                'payment_method' => $paymentMethod,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function updateDefaultPaymentMethod(Request $request) {

        try {
            $customerId = $request->customer_id;



        $customer = $this->stripe->customers->update($customerId, [
            'invoice_settings' => ['default_payment_method' => $request->payment_method_id],
        ]);

            return response()->json($customer, 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function createPaymentIntentForSubscription($amount, $payment_method)
    {
        $user = Auth::user();
        $customer_id = $user->stripe_customer_id;
        $subscription_id = $user->stripe_subscrption_id;


        // Create a payment intent for the specified amount
        $paymentIntent = $this->stripe->paymentIntents->create([
            'amount' => $amount,
            'currency' => 'usd',
            'customer' => $customer_id,
            'payment_method' => $payment_method,
            'receipt_email' => $user->email, 
            'return_url' => config('app.url').'/digital-signage/billings',
            'confirm' => true,
            'metadata' => [
                'user_id' => $user->id, 
                'subscription_id' => $subscription_id,
            ],

        ]);

        $this->extendSubscriptionDueDate($subscription_id);

        return $paymentIntent;
    }

    private function extendSubscriptionDueDate($subscriptionId)
    {
        // Retrieve the subscription
        $subscription = $this->stripe->subscriptions->retrieve($subscriptionId);

        if(!$subscription) {
            return "No Subscription found";
        }

        $newDue =  $subscription->days_until_due ? $subscription->days_until_due + 30 : 30;
        // Update the subscription to extend the billing cycle anchor
        $updatedSubscription = $this->stripe->subscriptions->update($subscription->id, [
            'days_until_due' => $newDue,
        ]);

        return $updatedSubscription;
    }
}
