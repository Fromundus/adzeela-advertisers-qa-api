<?php

namespace App\Http\Controllers;

use App\Services\TransactionService;

class TransactionController extends Controller {

    protected $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    public function getTransactionsByUser($type){
        $transaction = $this->transactionService->getTransactionsByUser($type);
        return $transaction;
    }
}