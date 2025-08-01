<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'created_by',
        'status',
        'media_id',
    ];

    public function media()
    {
        return $this->belongsTo(Media::class, 'media_id');
    }    
}
