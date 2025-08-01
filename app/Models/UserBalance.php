<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserBalance extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'current_balance',
        'total_revenue',
    ];


    /**
     * Get the user that owns the balance.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }


    // Optional: If you want to add a scope for specific balance types (e.g., active balances)
    /*
    public function scopeActive($query)
    {
        return $query->where('active', true); // Example: Assuming you have an 'active' column
    }
    */

    // helper function to format currency
    public function formattedBalance($balanceType = 'current_balance') {
        return '$' . number_format($this->$balanceType, 2);
    }

}