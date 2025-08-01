<?php

namespace App\Http\Controllers;

use App\Services\UserBalanceService;

class UserBalanceController extends Controller {

    protected $userBalanceService;

    public function __construct(UserBalanceService $userBalanceService)
    {
        $this->userBalanceService = $userBalanceService;
    }

    public function showUserBalance(){
        $userBalance = $this->userBalanceService->showUserBalance();
        return $userBalance;
        
    }

    public function showStripeUserBalance(){
        $userBalance = $this->userBalanceService->showStripeUserBalance();
        return $userBalance;
    }
}