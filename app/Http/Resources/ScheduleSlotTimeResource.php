<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleSlotTimeResource extends JsonResource{

    public function toArray(Request $request): array{
        return [
            'id' => $this->id,
            'schedule_id' => $this->schedule_id,
            'tv_screen_id' => $this->tv_screen_id,
            'date' => $this->date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'schedule' => new ScheduleSlotsResource($this->whenLoaded('slot')),
            'tv_screen' => new TvScreenResource($this->whenLoaded('tvScreen')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'status' => (int) $this->status,
        ];
    }

}
