<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TvScreenLocationHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        "tv_screen_id",
        "latitude",
        "longitude",
    ];

    public function tvScreen(){
        return $this->belongsTo(TvScreen::class);
    }
}
