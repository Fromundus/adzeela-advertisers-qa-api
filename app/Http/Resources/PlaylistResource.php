<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlaylistResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $totalSize = $this->playlist_files->sum(function ($file) {
            return $this->parseFileSize($file->size);
        });

        return [
            'id' => $this->id,
            'name' => $this->name,
            'setup' => $this->setup,
            'playlist_files' => FileResource::collection($this->playlist_files) ,
            'size' => $this->formatFileSize($totalSize),
            'play_url' => env('REACT_APP_URL') . '/play/' . $this->id,
            'preview'=> $this->getPreview($this->playlist_files),
            'preview_type'=> $this->getPreviewType($this->playlist_files),
            'count' => $this->playlist_files->count(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'status' => $this->status,
        ];
    }

    function getPreviewType($playslist_files){
        foreach ($playslist_files as $file) {
            return $file->type;
        }
    }

    function getPreview($playslist_files){
        foreach ($playslist_files as $file) {
            return  config('app.url')  . '/api/file/' . $file->id;
        }

        // dd($playslist_files[0]->id);
        // dd($playslist_files[0]->id);
        // get first file and return as preview
        // return env('APP_URL') . '/api/file/' . $playslist_files[0]->id;
        // $preview = [];
        // foreach ($playslist_files as $file) {
        //     $preview[] = env('APP_URL') . '/api/file/' . $file->id;
        // }
        // return $preview;

    }

    /**
     * Convert file size to bytes.
     *
     * @param string $size
     * @return float
     */
    private function parseFileSize(string $size): float
    {
        $size = strtoupper($size);
        $unit = preg_replace('/[^A-Z]/', '', $size);
        $value = preg_replace('/[^0-9.]/', '', $size);

        switch ($unit) {
            case 'KB':
                return $value * 1024;
            case 'MB':
                return $value * 1024 * 1024;
            case 'GB':
                return $value * 1024 * 1024 * 1024;
            default:
                return $value;
        }
    }

    /**
     * Format bytes to human-readable size.
     *
     * @param float $bytes
     * @return string
     */
    private function formatFileSize(float $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } elseif ($bytes > 1) {
            return $bytes . ' bytes';
        } elseif ($bytes == 1) {
            return $bytes . ' byte';
        } else {
            return '';
        }
    }
}
