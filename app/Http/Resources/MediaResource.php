<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $totalSize = $this->files->sum(function ($file) {
            return $this->parseFileSize($file->size);
        });



        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'files' => FileResource::collection($this->files),
            'size' => $this->formatFileSize($totalSize),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'displayName' => $this->getFileName($this->files),
            'displayImage' => $this->getFileUrl($this->files),
            'fileType' => $this->getFileType($this->files),
            'status' => $this->status,
        ];
    }

    /**
     * Convert file size to bytes.
     *
     * @param string $size
     * @return float
     */
    function getFileType($files){
        // return null if no files
        if (count($files) === 0) {
            return null;
        }

        return $this->type === 'file' ? $this->files[0]->type : null;
    }

    function getFileName($files){
        // return null if no files
        if (count($files) === 0) {
            return null;
        }
        // return the first file name
        return $files[0]->name;
    }

    function getFileUrl($files){
        // return null if no files
        if (count($files) === 0) {
            return null;
        }
        // return the first file url
        return config('app.url')  . '/api/file/' . $files[0]->id;
    }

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
