<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\StripeInvoiceService;
use Illuminate\Http\Request;

class StripeInvoiceController extends Controller
{
    protected $stripeService;

    public function __construct(StripeInvoiceService $stripeService)
    {
        $this->stripeService = $stripeService;
    }


    public function getInvoice($customerId)
    {
            $invoices = $this->stripeService->getInvoice($customerId);
            return $invoices;
    }


    public function payInvoice(Request $request)
    {
            $invoices = $this->stripeService->payInvoice($request);
            return $invoices;
   
    }

}