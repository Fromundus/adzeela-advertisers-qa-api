<?php

namespace App\Http\Resources;

use App\Models\File;
use getID3;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class FileLiteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    
     public function toArray(Request $request): array
    {
        $duration = null;

        if ($this->mime_type === 'mp4') { 
            $duration = $this->getVideoDuration($this->path);
        }

        return [
            'id' => $this->id,
            'media_id' => $this->media_id,
            'name' => $this->name,
            'path' => $this->path,
            'displayImage' => config('app.url') . '/api/file/' . $this->id,
            'type' => $this->type,
            'size' => $this->size,
            'mime_type' => $this->mime_type,
            'orientation' => $this->orientation,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'delay' => $duration,
            'carousel' => 'ads',
        ];
    }

    protected function getVideoDuration($filePath)
    {
        $file_path = Storage::path($filePath);
    
        if (!File::exists($file_path)) {
            error_log("File does not exist: " . $file_path);
            return null;
        }
    
        try {
            $getID3 = new getID3;
            $fileInfo = $getID3->analyze($file_path);
    
            if (isset($fileInfo['playtime_seconds'])) {
                return (float) $fileInfo['playtime_seconds'];
            }
    
            return null;
        } catch (\Exception $e) {
            error_log('getID3 error: ' . $e->getMessage());
            return null;
        }
    }
}
