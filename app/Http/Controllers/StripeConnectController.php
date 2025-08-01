<?php

namespace App\Http\Controllers;

use App\Services\StripeConnectService;
use Illuminate\Http\Request;

class StripeConnectController extends Controller
{
    protected $stripeConnectService;

    public function __construct(StripeConnectService $stripeConnectService)
    {
        $this->stripeConnectService = $stripeConnectService;
    }

    public function createConnectAccount()
    {
        $result = $this->stripeConnectService->createConnectAccount();
        return $result;

    }

        public function updateConnectAccount()
    {
        $result = $this->stripeConnectService->updateConnectAccount();
        return $result;

    }

    public function handleStripeConnectReturn()
    {
        $result = $this->stripeConnectService->handleStripeConnectReturn();
        return $result;
     
    }

    public function checkConnectionStatus()
    {
        $result = $this->stripeConnectService->checkConnectionStatus();
        return  $result;
    }

    public function refreshAccountLink()
    {
        $result = $this->stripeConnectService->refreshAccountLink();
        return  $result; 
    }
}