<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\PlaylistResource;
use App\Mail\PlaylistApproveEmail;
use App\Mail\PlaylistDisapproveEmail;
use App\Models\Playlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PlaylistController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(PaginationRequest $request)
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'name');
        $search = $request->input('search', null);
        $sortBy = $request->input('sortBy', 'id');
        $sortDir = $request->input('sortDir', 'asc');

        $data = Playlist::whereNotNull('created_by')
            ->when($search && $filter, function ($query) use ($search, $filter) {
                if ($filter === 'name') {
                    return $query->where('name', 'like', "%{$search}%");
                } elseif ($filter === 'email') {
                    return $query->where('email', 'like', "%{$search}%");
                }
            })
            ->when($sortBy, function ($query) use ($sortBy, $sortDir) {
                return $query->orderBy($sortBy, $sortDir);
            })
            ->orderBy('updated_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return PlaylistResource::collection($data);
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

        $playlist = Playlist::with('user')->find($id);

        if (!$playlist) {
            return response()->json([
                'message' => 'Playlist not found',
            ], 404);
        }

        if ($status == -1) {
            Mail::to($playlist->user->email)->send(new PlaylistDisapproveEmail($playlist->user->name, $playlist->name));
        } elseif ($status == 1) {
            Mail::to($playlist->user->email)->send(new PlaylistApproveEmail($playlist->user->name, $playlist->name));
        }

        $playlist->update([
            'status' => $status,
        ]);

        return response()->json([
            'message' => 'Playlist status updated successfully',
        ]);
    }
}
