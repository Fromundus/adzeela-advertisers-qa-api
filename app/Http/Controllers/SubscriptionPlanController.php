<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionPlanService;


class SubscriptionPlanController extends Controller
{
    protected $subscriptionPlanService;

    public function __construct(SubscriptionPlanService $subscriptionPlanService)
    {
        $this->subscriptionPlanService = $subscriptionPlanService;
    }



    public function getSubscriptionPlan()
    {
        $plans = $this->subscriptionPlanService->retrievePlanLimits("free", "Promoter");
        return $plans;
    }
}
