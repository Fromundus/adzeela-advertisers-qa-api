<?php

namespace App\Http\Controllers;

use App\Services\FileService;
use App\Services\MediaService;
use Illuminate\Http\Request;


class MediaController extends Controller
{

    protected $mediaService;

    public function __construct(MediaService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    public function index(Request $request)
    {
        $medias = $this->mediaService->index($request);
        return $medias;
    }

    public function store(Request $request, FileService $fileService)
    {
        $mediaResource = $this->mediaService->store($request, $fileService);
        return $mediaResource;
    }

    public function show($id)
    {
        $media = $this->mediaService->show($id);
        return $media;
    }

    public function update(Request $request, $id, FileService $fileService)
    {
        $mediaResource = $this->mediaService->update($request, $id, $fileService);
        return $mediaResource;
    }

    public function addFiles(Request $request, $id, FileService $fileService)
    {
        $fileResource = $this->mediaService->addFiles($request, $id, $fileService);
        return $fileResource;
    }

    public function removeFile($id)
    {
        $fileResource = $this->mediaService->removeFile($id);
        return $fileResource;
    }

    public function get_public_file($id)
    {
        $img_str_path = $this->mediaService->get_public_file($id);
        return $img_str_path;
    }

    public function destroy($id)
    {
        return $this->mediaService->destroy($id);
    }
}
