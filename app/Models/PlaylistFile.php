<?php

namespace App\Models;

use App\Events\PlaylistFileUpdated;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlaylistFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'playlist_id',
        'file_id'
    ];

    public function playlist()
    {
        return $this->belongsTo(Playlist::class);
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($playlistFile) {
            broadcast(new PlaylistFileUpdated($playlistFile));
        });

        static::updated(function ($playlistFile) {
            broadcast(new PlaylistFileUpdated($playlistFile));
        });

        static::deleted(function ($playlistFile) {
            broadcast(new PlaylistFileUpdated($playlistFile));
        });
    }
}
