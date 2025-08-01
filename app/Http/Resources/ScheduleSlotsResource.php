<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleSlotsResource extends JsonResource{

    public function toArray(Request $request): array{
        return [
            'id' => $this->id,
            'slot_name' => $this->slot_name,
            'schedule_type' => $this->schedule_type,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'status' => $this->status,
            'schedules' => $this->whenLoaded('timeSlots'),
            'files' => ScheduleFileResource::collection($this->whenLoaded('files')),
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }

}
