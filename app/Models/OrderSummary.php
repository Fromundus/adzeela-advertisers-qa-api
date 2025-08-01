<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderSummary extends Model
{
    use HasFactory;

    protected $table = 'order_summary';
    protected $fillable = [
        'subtotal',
        'amount_payable',
        'payment_method',
        'tax',
        'scheduled_slot_id',
    ];

    /**
     * Get the scheduled slot that owns the OrderSummary.
     */
    public function scheduledSlot(): BelongsTo
    {
        return $this->belongsTo(ScheduleSlots::class);
    }
}