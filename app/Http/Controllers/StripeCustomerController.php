<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\StripeCustomerService;
use Illuminate\Http\Request;

class StripeCustomerController extends Controller
{
    protected $stripeService;

    public function __construct(StripeCustomerService $stripeService)
    {
        $this->stripeService = $stripeService;
    }


    // public function createCustomer(Request $request)
    // {
    //     $data = $request->validate([
    //         'email' => 'required|email',
    //         'name' => 'nullable|string',
    //         // Add other customer data as needed
    //     ]);

    //     try {
    //         $customer = $this->stripeService->createCustomer($data);
    //         return response()->json(['customer' => $customer]);
    //     } catch (\Stripe\Exception\ApiErrorException $e) {
    //         return response()->json(['error' => $e->getMessage()], 400);
    //     }
    // }

    public function getCustomers()
    {
            $customers = $this->stripeService->getCustomers();
            return $customers;
  
    }

    public function getCustomerById($id)
    {

            $customers = $this->stripeService->getCustomerById($id);
            return  $customers;
      
    }


    public function getCustomerPaymentMethods($id)
    {
            $customer_payment_methods = $this->stripeService->getCustomerPaymentMethods($id);
            return $customer_payment_methods;
 
    }
}