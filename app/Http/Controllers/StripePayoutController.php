<?php

namespace App\Http\Controllers;

use App\Services\StripePayoutService;
use Illuminate\Http\Request;

class StripePayoutController extends Controller
{

    protected $stripePayoutService;

    public function __construct(StripePayoutService $stripePayoutService)
    {
        $this->stripePayoutService = $stripePayoutService;
    }

    public function createPayout(Request $request)
    {

        $payout =  $this->stripePayoutService->createPayout($request);
        return $payout;
    }
}
