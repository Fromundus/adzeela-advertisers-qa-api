<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Playlist extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    protected $fillable = [
        'name',
        'type',
        'created_by',
        'status',
    ];

    public function playlist_files()
    {
        return $this->hasManyThrough(File::class, PlaylistFile::class, 'playlist_id', 'id', 'id', 'file_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
