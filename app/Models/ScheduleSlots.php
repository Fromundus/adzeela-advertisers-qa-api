<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduleSlots extends Model{
    use HasFactory;
    protected $table = 'scheduled_slots';
    protected $fillable = [
        'tv_screen_id', 'slot_name', 'file_type', 'schedule_type', 'media_id','business_type','is_legal_age','created_at', 'updated_at'
    ];

    public function timeSlots()
    {
        return $this->hasMany(ScheduleSlotsTime::class, 'schedule_id', 'id');
    }

    public function tvScreen()
    {
        return $this->hasOne(TvScreen::class, 'id', 'tv_screen_id');
    }

    public function tv_screens()
    {
        return $this->belongsToMany(TvScreen::class, 'scheduled_slots_tv_screens', 'scheduled_slot_id', 'tv_screen_id');
    }

    public function files()
    {
        return $this->hasMany(ScheduleSlotFiles::class, 'schedule_slot_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
