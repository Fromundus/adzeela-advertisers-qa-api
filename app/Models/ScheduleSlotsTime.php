<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduleSlotsTime extends Model{
    use HasFactory;
    protected $table = 'scheduled_time_slots';
    protected $fillable = [
        'tv_screen_id', 'schedule_id', 'date', 'start_time', 'end_time', 'status', 'is_exclusive', 'created_at', 'updated_at'
    ];

    public function slot()
    {
        return $this->belongsTo(ScheduleSlots::class, 'schedule_id', 'id');
    }

    public function tvScreen()
    {
        return $this->hasOne(TvScreen::class, 'id', 'tv_screen_id');
    }
}
