<?php

namespace App\Services;

use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Auth;
use Stripe\Product;
use Stripe\Service\TestHelpers\CustomerService;
use Stripe\StripeClient;

class StripePlanService
{
    protected $stripe;
    protected $subscriptionPlanService;
    protected $userService;
    protected $subscriptionService;


    public function __construct(SubscriptionPlanService $subscriptionPlanService, UserService $userService, StripeSubscriptionService $subscriptionService)
    {
        $this->subscriptionPlanService = $subscriptionPlanService;
        $this->userService = $userService;
        $this->subscriptionService = $subscriptionService;

        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    public function getPlanById($id)
    {
        try {
            $product = $this->stripe->products->retrieve($id, []);

            $user_type = strtolower($this->userService->getCurrentUser()->user_types->user_type);

            if (isset($product->metadata['role']) && $product->metadata['role'] === $user_type) {
                $data = $this->getPlanDetails($product);
            }

            return response()->json($data, 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function getPlans()
    {

        try {
            $products = $this->stripe->products->all([
                'active' => true
            ]);
            $user_type = strtolower($this->userService->getCurrentUser()->user_types->user_type);

            // Loop through products to fetch their associated prices
            foreach ($products->data as $product) {

                if (isset($product->metadata['role']) && $product->metadata['role'] === $user_type) {

                    $data[] = $this->getPlanDetails($product);
                }
            }

            $customerId = $this->userService->getCurrentUser()->stripe_customer_id;
            $subscriptions = null;
            if($customerId) {
                $subscriptions = $this->subscriptionService->getCustomerSubscription($customerId)->original;
            }


            $freeProduct =  [
                'id' => '1',
                'name' => 'Free Plan',
                'description' => 'This is free plan',
                'active' => true,
                'amount' => 0,
                'interval' => 'month',
                'is_current_plan' => $this->getUserCurrentPlan('Free Plan'),
                'plan_details' => $this->subscriptionPlanService->retrievePlanLimits('free', $user_type),
            ];

            $data[] = $freeProduct;

            return response()->json($this->sortPlans($data), 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    private function getPlanDetails(Product $product)
    {
        // prices associated with this product
        $prices = $this->stripe->prices->all([
            'product' => $product->id,
        ]);

        $plan_details = $this->subscriptionPlanService->retrievePlanLimits($product->metadata['plan_type'], $product->metadata['role']);
        $data = [
            'id' => $product->id,
            'name' => $product->name,
            'metadata' => $product->metadata,
            'description' => $product->description,
            'active' => $product->active,
            'created' => $product->created,
            'role' => $product->metadata['role'],
            'plan_type' => $product->metadata['plan_type'],
            'amount' => $prices->data[0]->unit_amount / 100,
            'currency' => $prices->data[0]->currency,
            'interval' => $prices->data[0]->recurring->interval,
            'plan_details' => $plan_details,
            'is_current_plan' => $this->getUserCurrentPlan($product->name),
            'price_id' => $prices->data[0]->id

        ];

        return $data;
    }


    private function sortPlans(array $data)
    {
        // sort the products
        $order = ['Free Plan', 'Basic Plan', 'Standard Plan', 'Premium Plan'];

        usort($data, function ($a, $b) use ($order) {
            return array_search($a['name'], $order) - array_search($b['name'], $order);
        });

        return $data; 
    }

    private function getUserCurrentPlan($plan_name){
        $user = Auth::user();

        $subscription_plan = SubscriptionPlan::with('users')->where('id', $user->subscription_plan_id)->first();

        if($subscription_plan && $plan_name === $subscription_plan->name) {
            return true;
        }
        return false;
    }

    // private function isCustomerSubscribedToPrice($customerId, $priceIdToCheck) {
    //     try {

    //         if(!$customerId) {
    //             return false;
    //         }

    //         $subscriptions = $this->stripe->subscriptions->all([
    //             'customer' => $customerId,
    //         ]);

    //         $isSubscribedToPrice = false;

    //         foreach ($subscriptions->data as $subscription) {
    //             foreach ($subscription->items->data as $item) {
    //                 $price = $item->price;
    //                 if ($price && $price->id === $priceIdToCheck) {
    //                     $isSubscribedToPrice = true;
    //                     break 2;
    //                 }
    //             }
    //         }

    //         return $isSubscribedToPrice;

    //     } catch (\Stripe\Exception\ApiErrorException $e) {
    //         // \Log::error("Stripe Error: " . $e->getMessage());
    //         return response()->json(['error' => $e->getMessage()], 400);

    //         // return false;
    //     } catch (\Exception $e) {
    //         // \Log::error("General Error: " . $e->getMessage());
    //         return response()->json(['error' => $e->getMessage()], 400);

    //         // return false;
    //     }
    // }
}
