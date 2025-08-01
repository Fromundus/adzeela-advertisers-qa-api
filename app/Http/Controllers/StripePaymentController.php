<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StripePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StripePaymentController extends Controller
{
    protected $stripePaymentService;

    public function __construct(StripePaymentService $stripePaymentService)
    {
        $this->stripePaymentService = $stripePaymentService;
    }

    // public function createPaymentIntent(Request $request)
    // {
    //     $paymentIntent = $this->stripePaymentService->createPaymentIntent($request);
    //     return $paymentIntent;
    // }

    public function getPaymentIntents()
    {
        $payments = $this->stripePaymentService->getPaymentIntents();
        return $payments;
    }

    public function createPaymentMethod(Request $request)
    {

        $payments = $this->stripePaymentService->createPaymentMethod($request);
        return $payments;
    }

    public function getPaymentMethods($stripe_customer_id)
    {
        $payment_methods = $this->stripePaymentService->getPaymentMethods($stripe_customer_id);
        return  $payment_methods;
    }


    public function createPaymentIntent(Request $request)
    {
        $user = User::find(Auth::id());

        $data = [
            'amount' => (int) $request->total_price * 100,
            'currency' => 'usd',//$request->currency,
            'customer' => $user->stripe_customer_id, 
            'receipt_email' => $user->email, 
            'metadata' => [
                'user_id' => $user->id,
              ],
            'automatic_payment_methods' => ['enabled' => true], //??
            'return_url' => config('app.url').'/digital-signage/scheduled-slot',
            'confirm' => true,

            // 'payment_method' => $request->payment_method
        ];


        return $this->stripePaymentService->createPaymentIntent($data);
    }

    public function createPaymentIntentForSubscription(Request $request){
        $amount = $request->amount;
        $payment_method = $request->payment_method;


        return $this->stripePaymentService->createPaymentIntentForSubscription($amount, $payment_method );
    }

    public function updateDefaultPaymentMethod(Request $request){
        return $this->stripePaymentService->updateDefaultPaymentMethod($request);

    }
}
