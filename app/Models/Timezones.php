<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Timezones extends Model
{
    protected $fillable = [
        'name',      
        'timezone',   
        'country_code',
        'admin1_code',

    ];
}
