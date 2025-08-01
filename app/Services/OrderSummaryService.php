<?php

namespace App\Services;

use App\Models\OrderSummary;
use Illuminate\Support\Facades\Auth;

class OrderSummaryService
{
    /**
     * Get all order summaries.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAll()
    {
    return OrderSummary::join('scheduled_slots', 'order_summary.scheduled_slot_id', '=', 'scheduled_slots.id')
            ->select(
                'order_summary.*',
                'scheduled_slots.slot_name',
                'scheduled_slots.file_type',
                'scheduled_slots.business_type',
                'scheduled_slots.is_legal_age'
            )
            ->where('scheduled_slots.created_by', '=', Auth::id())
            ->get();  
        
        }

    /**
     * Get an order summary by its ID.
     *
     * @param  int  $id
     * @return \App\Models\OrderSummary|null
     */
    public function getById(int $id)
    {
        return OrderSummary::findOrFail($id);
    }

    /**
     * Create a new order summary.
     *
     * @param  array  $data
     * @return \App\Models\OrderSummary
     */
    public function create(array $data)
    {
        return OrderSummary::create($data);
    }

    /**
     * Update an existing order summary.
     *
     * @param  int  $id
     * @param  array  $data
     * @return \App\Models\OrderSummary
     */
    public function update(int $id, array $data)
    {
        $orderSummary = OrderSummary::findOrFail($id);
        $orderSummary->update($data);
        return $orderSummary;
    }

    /**
     * Delete an order summary.
     *
     * @param  int  $id
     * @return bool|null
     */
    public function delete(int $id)
    {
        return OrderSummary::destroy($id);
    }
}