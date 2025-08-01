<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\StripeSubscriptionService;
use Illuminate\Http\Request;

class StripeSubscriptionController extends Controller
{
    protected $stripeService;

    public function __construct(StripeSubscriptionService $stripeService)
    {
        $this->stripeService = $stripeService;
    }


    public function createSubscription(Request $request)
    {
        $subscription = $this->stripeService->createOrUpdateSubscription($request);
        return $subscription;
    }

    public function cancelSubscription(Request $request)
    {
        $subscription = $this->stripeService->cancelSubscription($request);
        return $subscription;
    }
    
    

    public function getSubscriptions()
    {
        $subscriptions = $this->stripeService->getSubscriptions();
        return $subscriptions;
    }

    public function getCustomerSubscription($id)
    {
        $subscription = $this->stripeService->getCustomerSubscription($id);
        return $subscription;
    }


    public function daysUntilSubscriptionExpiry($id)
    {
        $subscriptionExpiry = $this->stripeService->daysUntilSubscriptionExpiry($id);
        return $subscriptionExpiry;
    }

    public function subscriptionPaymentReminder(){
        return $this->stripeService->subcriptionsPaymentReminder();
    }

    public function updateExpiredSubscriptionOfUser(){
        return $this->stripeService->updateExpiredSubscriptionOfUser();
    }
}
