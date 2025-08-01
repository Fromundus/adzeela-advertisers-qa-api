<?php

namespace App\Services;

use App\Models\Payment;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function index()
    {

    }

    public function store(array $paymentData)
    {
        try {
            DB::beginTransaction();

            $payment = new Payment();

    

            $payment->fill($paymentData);  

            $payment->save();

            DB::commit(); 

            return $payment; 

        } catch (Exception $e) {
            DB::rollBack(); // Rollback if an error occurs

            // Log the exception for debugging (important!)
            logger()->error("Error creating payment: " . $e->getMessage());

            // Optionally rethrow the exception or return a specific error response
            throw $e; // Or: return false; or: return ['error' => $e->getMessage()];
        }
    }

    public function show()
    {
        
    }

    public function update()
    {
        
    }
}