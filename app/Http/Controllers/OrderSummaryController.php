<?php

namespace App\Http\Controllers;

use App\Services\OrderSummaryService;
use Illuminate\Http\Request;

class OrderSummaryController extends Controller
{
    protected $orderSummaryService;

    public function __construct(OrderSummaryService $orderSummaryService)
    {
        $this->orderSummaryService = $orderSummaryService;
    }

    public function index()
    {
        $orderSummaries = $this->orderSummaryService->getAll();
        return $orderSummaries;
    }

    public function show($id)
    {
        $orderSummary = $this->orderSummaryService->getById($id);
        return $orderSummary;
    }


    // public function update(Request $request, $id)
    // {
    //     $data = $request->validate([
    //         'status' => 'required|string',
    //         'subtotal' => 'required|numeric',
    //         'amount_payable' => 'required|numeric',
    //         'payment_method' => 'nullable|string',
    //         'tax' => 'required|numeric',
    //         'scheduled_slot_id' => 'required|exists:scheduled_slots,id',
    //     ]);

    //     $orderSummary = $this->orderSummaryService->update($id, $data);
    // }

    public function destroy($id)
    {
        $this->orderSummaryService->delete($id);
    }
}