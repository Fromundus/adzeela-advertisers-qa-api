<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Link extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by',
        'url',
        'name',
        'created_at',
        'created_by',
    ];

    /**
     * Get the user that created the link.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}