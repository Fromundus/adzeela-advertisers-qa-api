<?php

namespace App\Http\Controllers;


use App\Services\StripeWebhookService;
use Illuminate\Http\Request;

use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class WebhookController extends Controller {

    protected $stripeWebhookService;

    public function __construct(StripeWebhookService $stripeWebhookService)
    {
        $this->stripeWebhookService = $stripeWebhookService;
    }

    public function handleStripeWebhook(Request $request)
    {
        // Comment this if you to do testing
        $endpointSecret = config('services.stripe.webhook');
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
    
        try {
            $event = Webhook::constructEvent(
                $payload, $sigHeader, $endpointSecret
            );
        } catch (\UnexpectedValueException $e) {
        return response()->json(['message' => 'Invalid payload ' . $e->getMessage()], 400); 

            return response('Invalid payload', 400); 
        } catch (SignatureVerificationException $e) {
            return response()->json(['message' => 'Invalid signature '. $e->getMessage()], 400); 
        }
    
        $type = $event->type;
        $data = $event->data->object;

        // $type = $request->type; 
        // $data = $request->data; 
    
        switch ($type) {
            case (strpos($type, '.succeeded') !== false || strpos($type, '.created') !== false):
                $status = "Success";
                return $this->stripeWebhookService->handlePayment($data, $status);
            case strpos($type, '.failed') !== false:
                $status = "Failed";
                return  $this->stripeWebhookService->handlePayment($data, $status);
            default:
                return response('Unhandled event type', 200); 
        }
    
    }

}