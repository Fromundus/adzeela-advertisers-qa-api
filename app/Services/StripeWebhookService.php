<?php

namespace App\Services;

use App\Mail\PaymentConfirmationEmail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class StripeWebhookService
{

    public function handlePayment($data, $status)
    {
        try {
            $user = User::where('stripe_customer_id', $data['object']['customer'])->first();
            if ($user) {
                Mail::to($user->email)->send(new PaymentConfirmationEmail($user->name, $data['object']['amount'], $status));
                return response()->json(['message' => 'Email has been sent successfully.']);
            } else {
                return response()->json(['message' => 'No user with customer id found']);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Email sending failed. ' . $e->getMessage()]);
        }
    }
}
