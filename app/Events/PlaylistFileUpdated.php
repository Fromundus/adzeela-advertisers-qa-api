<?php

namespace App\Events;

use App\Models\PlaylistFile;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlaylistFileUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    public $playlistFile;


    /**
     * Create a new event instance.
     */
    public function __construct(PlaylistFile $playlistFile)
    {
        $this->playlistFile = $playlistFile;
    }

    public function broadcastOn()
    {
        return new Channel('playlist-file-updates');
    }

    public function broadcastWith()
    {
        return [
            'playlistFile' => $this->playlistFile,
        ];
    }
}
