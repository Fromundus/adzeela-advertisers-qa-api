<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\StripePlanService;

class StripePlansController extends Controller
{
    protected $stripeService;

    public function __construct(StripePlanService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    public function getPlanById($id)
    {
        $plans = $this->stripeService->getPlanById($id);
        return $plans;
    }

    public function getPlans()
    {
        $plans = $this->stripeService->getPlans();
        return $plans;
    }
}
