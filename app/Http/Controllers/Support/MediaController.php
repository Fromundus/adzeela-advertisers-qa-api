<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaginationRequest;
use App\Models\Media;
use Illuminate\Http\Request;
use App\Services\FileService;
use App\Services\MediaService;

class MediaController extends Controller
{
    protected $mediaService;

    public function __construct(MediaService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(PaginationRequest $request)
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'name');
        $search = $request->input('search', null);
        $sortBy = $request->input('sortBy', 'created_at');
        $sortDir = $request->input('sortDir', 'desc');

        $filters = [
            'page' => $page,
            'per_page' => $perPage,
            'filter' => $filter,
            'search' => $search,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
        ];

        $medias = $this->mediaService->paginated($filters);
        
        return $medias;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function approval(Request $request, string $id)
    {
        $request->validate([
            'status' => 'required|string|in:-1,0,1',
        ]);

        $status = $request->input('status', -1);

        $media = Media::find($id);

        if (!$media) {
            return response()->json([
                'message' => 'Media not found',
            ], 404);
        }

        $media->update([
            'status' => $status,
        ]);

        return response()->json([
            'message' => 'Media status updated successfully',
        ]);
    }
}
