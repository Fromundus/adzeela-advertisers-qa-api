<?php

namespace App\Services;

use App\Mail\PaymentReminder;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Stripe\StripeClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class StripeSubscriptionService
{
    protected $stripe;
    protected $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
        $this->transactionService = $transactionService;
    }



    public function getSubscriptions()
    {

        try {
            $subscriptions = $this->stripe->subscriptions->all(['limit' => 10]);
            return response()->json($subscriptions->data, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function getCustomerSubscription($customer_id)
    {
        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            $subscriptions = $stripe->subscriptions->all([
                'customer' => $customer_id,
                'status' => 'active'
            ]);
            return response()->json($subscriptions->data, 200);
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 400);
        }
    }


    public function daysUntilSubscriptionExpiry($customer_id)
    {
        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            $subscriptions = $stripe->subscriptions->all([
                'customer' => $customer_id,
                'status' => 'active'
            ]);

            $customer = $this->stripe->customers->retrieve($customer_id);

            if ($subscriptions->data[0]->status === 'active' || $subscriptions->data[0]->status === 'trialing') {

                $currentPeriodEnd = $subscriptions->data[0]->current_period_end;
                $collection_method = $subscriptions->data[0]->collection_method;
                $days_until_due = $subscriptions->data[0]->days_until_due;


                $now = Carbon::now();
                $expiryDateTimeStamp = Carbon::createFromTimestamp($currentPeriodEnd);

                $daysUntilExpiry = $collection_method === 'send_invoice' ? $days_until_due : $expiryDateTimeStamp->diffInDays($now);
                $status = $subscriptions->data[0]->status;
                $amount = $subscriptions->data[0]->plan->amount / 100;
                $expiryDate =  $collection_method === 'send_invoice' ? Carbon::now()->addDays($days_until_due)->format('F d, Y') : date("F d, Y", $currentPeriodEnd);
                $interval = ucfirst($subscriptions->data[0]->plan->interval);
                $interval .= "ly";
                $default_payment_method = $customer->invoice_settings->default_payment_method ?? $customer->default_source;
            } else {
                $daysUntilExpiry = null;
                $expiryDate = null;
                $amount = 0;
                $interval = null;
                $status = "Unknown subscription status: " . $subscriptions->data[0]->status;
                $default_payment_method = null;
                $collection_method = null;
            }

            return response()->json(
                [
                    'daysUntilExpiry' => $daysUntilExpiry,
                    'status' => $status,
                    'amount' => $amount,
                    'expiryDate' => $expiryDate,
                    'interval' => $interval,
                    'default_payment_method' => $default_payment_method,
                    'collection_method' => $collection_method,


                    //add default payment method

                ],
                200
            );
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function cancelSubscription()
    {
        $user = User::find(Auth::id());
        $subscriptions = $this->stripe->subscriptions->all([
            'customer' => $user->stripe_customer_id,
            'status' => 'active',
        ]);

        if (!$subscriptions) {
            return response()->json(['error' => 'No subscription found'], 404);
        }

        foreach ($subscriptions->data as $subscription) {
            $this->stripe->subscriptions->cancel($subscription->id);
        }

        $user->stripe_subscrption_id = null;
        $user->subscription_plan_id = $this->getSubscriptionPlan("free");

        $user->save();

        return response()->json("Subscription successfully cancel", 200);
    }

    public function createOrUpdateSubscription(Request $request)
    {
        $user = Auth::user();
        if ($user->stripe_subscrption_id === null || $user->stripe_subscrption_id === "") {
            $this->createSubscription($request);
        } else {
            $this->updateSubscription($request);
        }
    }

    public function createSubscription(Request $request)
    {
        try {
            $customerId = $request->customer_id;

            $collection_method = $request->auto_charge ? 'charge_automatically' : 'send_invoice';

            $subscriptionData = [
                'customer' => $customerId,
                'items' => [
                    [
                        'price' => $request->price_id,
                    ],
                ],
                'default_payment_method' => $request->payment_method_id,
                'collection_method' => $collection_method,
            ];
            
            if ($collection_method === "send_invoice") {
                $subscriptionData['days_until_due'] = 30;
            }

            $subscription = $this->stripe->subscriptions->create($subscriptionData);

            if ($subscription) {

                $product_metadata = $this->getSubscriptionWithMetadata($subscription->id);
                $sub_plan_metadata = $product_metadata[0]['metadata']['plan_type'];

                $amount = $subscription->items->data[0]->plan->amount / 100;
                $this->transaction($amount, $subscription->id);
                $user = User::find(Auth::id());
                $user->stripe_subscrption_id = $subscription->id;
                $user->subscription_plan_id = $this->getSubscriptionPlan($sub_plan_metadata);
                // update the subscription plan id here
                $user->save();

                // $this->stripe->customers->update($customerId, [
                //     'invoice_settings' => $request->payment_method_id,
                // ]);

            }

            return response()->json($subscription, 200);
        } catch (Exception $e) {
            throw new Exception($e->getMessage(), 500);
        }
    }

    public function updateSubscription(Request $request)
    {
        try {
            $customerId = $request->customer_id;

            $subscriptions = $this->stripe->subscriptions->all([
                'customer' => $customerId,
                'status' => 'active',
            ]);

            if (!$subscriptions) {
                return response()->json(['error' => 'No subscription found'], 404);
            }

            foreach ($subscriptions->data as $subscription) {
                $this->stripe->subscriptions->cancel($subscription->id);
               
            }

            return $this->createSubscription($request);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function subcriptionsPaymentReminder()
    {
        $customers = User::where('stripe_customer_id', '!=', null)->get();

        $activeSubscriptions = [];

        $now = Carbon::now();
        foreach ($customers as $customer) {
            $subscriptions = $this->stripe->subscriptions->all([
                'customer' => $customer->stripe_customer_id,
                'status' => 'active'
            ]);
            foreach ($subscriptions->data as $subscription) {
                $currentPeriodEnd = $subscription->current_period_end;
                $expiryDateTimeStamp = Carbon::createFromTimestamp($currentPeriodEnd);
                $daysUntilExpiry = $expiryDateTimeStamp->diffInDays($now);
                if ($subscription->status === 'active' && $daysUntilExpiry === 3) {

                    $activeSubscriptions[] = [
                        'name' => $customer->name,
                        'email' => $customer->email,
                    ];
                }
            }
        }

        return $this->paymentReminderEmail($activeSubscriptions);
    }

    private function paymentReminderEmail($paymentReminderEmail)
    { {
            try {
                foreach ($paymentReminderEmail as $reminder) {

                    Mail::to($reminder['email'])->send(new PaymentReminder($reminder['name']));
                    return response()->json(['message' => 'Email has been sent successfully.']);
                }
            } catch (\Exception $e) {
                return response()->json(['message' => 'Email sending failed. ' . $e->getMessage()]);
            }
        }
    }

    public function updateExpiredSubscriptionOfUser()
    {
        $customers = User::where('stripe_customer_id', '!=', null)
                         ->where('stripe_subscrption_id', '!=', null)
                         ->get();


        foreach ($customers as $customer) {
            $subscriptions = $this->stripe->subscriptions->all([
                'customer' => $customer->stripe_customer_id,
                'status' => 'canceled'
            ]);
            foreach ($subscriptions->data as $subscription) {
                
                $user = User::where('stripe_customer_id', '=', $subscription->customer)->first();
                if ($user) {
                    $user->stripe_subscrption_id = null;
                    $user->subscription_plan_id = $this->getSubscriptionPlan("Free");
                    $user->save();
                }
            }
        }

    }

    private function transaction($amount, $subscriptionId)
    {
        $data = [
            'user_id' =>  Auth::id(), // Or Auth::id()
            'type' => 'billing',
            'amount' => $amount,
            'status' => 'Sent',
            'transaction_id' => $subscriptionId,
            'details' => null,
        ];

        return $this->transactionService->createTransaction($data);
    }

    
        public function getSubscriptionWithMetadata($subscriptionId)
        {
    
            $subscription =  $this->stripe->subscriptions->retrieve($subscriptionId);
    
            $productsMetadata = [];
    
            foreach ($subscription->items->data as $item) {
                // Retrieve the price
                $price =  $this->stripe->prices->retrieve($item->price->id);
    
                // Retrieve the product
                $product = $this->stripe->products->retrieve($price->product);
    
                // Store the product metadata
                $productsMetadata[] = [
                    'product_id' => $product->id,
                    'metadata' => $product->metadata,
                ];
            }
    
            return $productsMetadata;
        }    

    private function getSubscriptionPlan($name) {
        $plan = SubscriptionPlan::where('name', 'like', '%' . $name . '%')->first();
    
        return $plan->id;
    }
}