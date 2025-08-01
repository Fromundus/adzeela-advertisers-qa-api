<?php

namespace App\Services;

use Illuminate\Http\Request;
use Stripe\StripeClient;

class StripeInvoiceService
{
    protected $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }


    public function getInvoice($customerId)
    {
        try {
            $invoices = $this->stripe->invoices->all(
                [
                    'customer' => $customerId,
                    'status' => 'open'
                ]
            );
            return response()->json($invoices->data, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function payInvoice(Request $request)
    {

        try {

            $invoice = $this->stripe->invoices->retrieve($request->invoiceId);
            $paymentIntent = $invoice->pay(); 
            $paymentIntent = $this->stripe->paymentIntents->create([
                'amount' => $invoice->amount,
                'currency' => $invoice->currency,
                'customer' => $request->customerId,
                'payment_method' => $request->paymentMethodId, 
                'confirm' => true,
                'off_session' => true,

            ]);

            return response()->json($paymentIntent, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
        }
    }

}