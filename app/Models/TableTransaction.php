<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TableTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type', // 'withdrawal' or 'billing'
        'amount',
        'status', // 'pending', 'completed', 'failed', 'refunded' (for billings)
        'transaction_id', // For external transaction IDs (e.g., Stripe, PayPal)
        'details', // JSON field for additional details (optional)
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
