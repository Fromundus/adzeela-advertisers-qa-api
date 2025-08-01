<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserLiteDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        "user_id",
        "vehicle_type",
        "plate_number",
        "license",
        "selfie_with_license",
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }
}