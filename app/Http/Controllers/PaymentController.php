<?php
namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function index()
    {
        $payments = $this->paymentService->index();
        return $payments;
    }

    // public function store(Request $request)
    // {
    //     $paymentResource = $this->paymentService->store($request);
    //     return $paymentResource;
    // }

    public function show($id)
    {
        $payment = $this->paymentService->show($id);
        return $payment;
    }

    public function update(Request $request, $id)
    {
        $paymentResource = $this->paymentService->update($request, $id);
        return $paymentResource;
    }


}