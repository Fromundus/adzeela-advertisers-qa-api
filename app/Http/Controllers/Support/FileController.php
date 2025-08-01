<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaginationRequest;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\FileResource;
use App\Models\File;

class FileController extends Controller
{
    private $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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

    public function get_file_by_type(PaginationRequest $request, $type)
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'name');
        $search = $request->input('search', null);
        $sortBy = $request->input('sortBy', 'created_at');
        $sortDir = $request->input('sortDir', 'desc');

        // $user = Auth::user();
        // if($user->created_by) {
        //     $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        // } else {
        //     $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        // }        
        
        // $files = DB::table('files')
        // ->join('medias', 'files.media_id', '=', 'medias.id')
        // ->where('files.type', $type)
        // ->where(function ($query) use ($user, $userIds) {
        //     $query->where('medias.created_by', $user->id)
        //         ->orWhereIn('medias.created_by', $userIds);
    
        //     if ($user->created_by !== null) {
        //         $query->orWhere('medias.created_by', $user->created_by);
        //     }
        // })
        // ->whereNotNull('medias.created_by')
        // ->select('files.*')
        // ->get();

        $files = File::where('type', $type)
            ->when($search && $filter, function ($query) use ($search, $filter) {
                if ($filter === 'name') {
                    return $query->where('name', 'like', "%{$search}%");
                } elseif ($filter === 'type') {
                    return $query->where('type', 'like', "%{$search}%");
                }
            })
            ->when($sortBy, function ($query) use ($sortBy, $sortDir) {
                return $query->orderBy($sortBy, $sortDir);
            })
            ->paginate($perPage, ['*'], 'page', $page);
            

        $fileResource = FileResource::collection($files);

        return $fileResource;
    }

    public function approval(Request $request, string $id)
    {
        $request->validate([
            'status' => 'required|string|in:-1,0,1',
        ]);

        $status = $request->input('status', -1);

        $file = File::find($id);

        if (!$file) {
            return response()->json([
                'message' => 'File not found',
            ], 404);
        }

        $file->update([
            'status' => $status,
        ]);

        return response()->json([
            'message' => 'File status updated successfully',
        ]);
    }
}
