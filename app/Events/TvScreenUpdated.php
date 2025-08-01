<?php

namespace App\Events;

use App\Models\TvScreen;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TvScreenUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $tvScreen;

    /**
     * Create a new event instance.
     */
    public function __construct(TvScreen $tvScreen)
    {
        $this->tvScreen = $tvScreen;
    }

    public function broadcastOn()
    {
        return new Channel('tvscreen-updates');
    }

    public function broadcastWith()
    {
        return [
            'tvScreen' => $this->tvScreen,
        ];
    }
}
