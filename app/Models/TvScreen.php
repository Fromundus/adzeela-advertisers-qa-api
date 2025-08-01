<?php

namespace App\Models;

use App\Events\TvScreenUpdated;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TvScreen extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'business_type' => 'json'
    ];

    protected $appends = ['full_address'];

    public function playlist()
    {
        return $this->belongsTo(Playlist::class);
    }

    public function link()
    {
        return $this->belongsTo(Link::class);
    }

    public function scheduleSlots()
    {
        return $this->hasMany(ScheduleSlotsTime::class);
    }

    public function getFullAddressAttribute()
    {
        return $this->address . ', ' . $this->city . ', ' . $this->state . ', ' . $this->country;
    }

    protected static function boot()
    {
        parent::boot();

        // static::created(function ($tvScreen) {
            // broadcast(new TvScreenUpdated($tvScreen));
        // });

        static::updated(function ($tvScreen) {
            broadcast(new TvScreenUpdated($tvScreen));
        });

        static::deleted(function ($tvScreen) {
            broadcast(new TvScreenUpdated($tvScreen));
        });
    }

    public function locationHistory(){
        return $this->hasMany(TvScreenLocationHistory::class);
    }
}
