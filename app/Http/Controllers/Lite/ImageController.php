<?php

namespace App\Http\Controllers\Lite;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class ImageController extends Controller
{
    public function show($path)
    {
        $updatedPath = 'public/' . $path;

        if (!Storage::exists($updatedPath)) {
            abort(404);
        }

        $file = Storage::get($updatedPath);
        $mime = Storage::mimeType($updatedPath);

        return response($file, 200)->header('Content-Type', $mime);
    }
}
