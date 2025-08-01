<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleFileResource extends JsonResource{

    public function toArray(Request $request): array{
        return [
            'id' => $this->id,
            'schedule_slot_id' => $this->schedule_slot_id,
            'file_id' => $this->file_id,
            'file' => new FileResource($this->whenLoaded('file')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

}
