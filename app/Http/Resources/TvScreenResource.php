<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TvScreenResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'full_address' => $this->full_address,
            'business_type' => $this->business_type,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'zip_code' => $this->zip_code,
            'setup' => $this->setup,
            'size' => $this->size,
            'playlist' => new PlaylistResource($this->playlist),
            'play_with' => $this->play_with,
            'link_id' => $this->link_id,
            'last_active_datetime' => $this->last_active_datetime,
            'price' => $this->price,
            'device_id' => $this->device_id,
            'country' => $this->country,
            'state' => $this->state,
            'status' => (int) $this->status,
            'city' => $this->city,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'active' => (int) $this->active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'schedule_slots' => ScheduleSlotTimeResource::collection($this->whenLoaded('scheduleSlots')),
            'schedule_slots_count' => $this->scheduleSlots->count(),
            'schedules' => ScheduleSlotsResource::collection($this->whenLoaded('schedules'))
        ];
    }
}
