<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'seller_id',
        'scheduled_slot_id',
        'amount',
        'currency',
        'payment_intent_id',
        'payment_method', // Make sure this matches the actual payment method string
        'status',         // E.g., 'pending', 'succeeded', 'failed'
        // Add other fillable fields as necessary
    ];

    // Relationships (if needed)
    public function customer() {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function seller() {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function scheduledSlot() {
        return $this->belongsTo(ScheduleSlots::class);
    }
}
