<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduleSlotFiles extends Model{
    use HasFactory;
    protected $table = 'schedule_slot_files';
    protected $fillable = [
        'file_id', 'schedule_slot_id'
    ];

    public function slot()
    {
        return $this->belongsTo(ScheduleSlots::class, 'schedule_slot_id', 'id');
    }

    public function file()
    {
        return $this->hasOne(File::class, 'id', 'file_id');
    }
}
