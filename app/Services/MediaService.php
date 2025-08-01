<?php

namespace App\Services;


use App\Http\Resources\FileResource;
use App\Http\Resources\MediaResource;
use App\Models\File;
use App\Models\Media;
use App\Services\FileService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


class MediaService
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index($request)
    {
        $user = Auth::user();
        $search = $request->search;

        if($user->created_by) {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        } else {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        }

        $medias = Media::with('files');
        $medias->where(function ($query) use ($user, $userIds) {
            $query->where('created_by', $user->id)
                ->orWhereIn('created_by', $userIds);
            if ($user->created_by !== null) {
                $query->orWhere('created_by', $user->created_by);
            }
        });

        $medias->when($search, function ($query, $search) {
            return $query->where('name', 'like', '%' . $search . '%');
        });

        $medias->orderBy('updated_at', 'desc');
        $medias = $medias->get();

        return MediaResource::collection($medias);
    }

    public function store(Request $request, FileService $fileService)
    {
        try {
            DB::beginTransaction();

            $files = $request->media_files;
            // dd($files);
            $new_media = new Media;
            $new_media->name = $request->name;
            $new_media->type = $request->type;
            $new_media->created_by = Auth::id();

            if ($new_media->save()) {
                foreach ($files as $file) {
                    $fileService->save_media($new_media->id, $file['base64'], $new_media->type, $file["name"]);
                }
            }

            DB::commit();


            $mediaResource = new MediaResource($new_media);

            return response()->json([
                'message' => 'Media created successfully',
                'media' => $mediaResource
            ], 201);
            
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => $e->getMessage(),
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {
        $media = Media::with('files')->find($id);

        if (!$media) {
            return response()->json([
                'message' => 'Media not found',
            ], 404);
        }

        return new MediaResource($media);
    }

    public function update(Request $request, $id, FileService $fileService)
    {
        // return $request->all();
        try {
            DB::beginTransaction();

            $validatedData = $request->validate([
                'name' => 'required|string',
                'type' => 'required|string',
                // 'existing_files' => 'array|nullable',
                // 'existing_files.*' => 'integer',
                // 'media_files' => 'nullable|array',
                // 'media_files.*' => 'nullable|string',
            ]);

            $media = Media::with('files')->find($id);

            // if (!$media) {
            //     return response()->json([
            //         'message' => 'Media not found',
            //     ], 404);
            // }

            $media->name = $validatedData['name'];
            $media->type = $validatedData['type'];
            $media->update();

            // $filesToRemove = $validatedData['existing_files'] ?? [];

            // dd($filesToRemove);

            // if (is_array($filesToRemove)) {
            //     foreach ($filesToRemove as $fileId) {
            //         $file = File::find($fileId);
            //         if ($file) {
            //             $file->delete();
            //             Storage::delete($file->path);
            //         }
            //     }
            // }

            // $files = $validatedData['media_files'] ?? [];
            // if (is_array($files)) {
            //     foreach ($files as $file) {
            //         $fileService->save_media($media->id, $file);
            //     }
            // }

            DB::commit();

            $mediaResource = new MediaResource($media);

            return response()->json([
                'message' => 'Media updated successfully',
                'media' => $mediaResource
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Error updating media',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function addFiles(Request $request, $id, FileService $fileService){
        try {
            $files = $request->all();

            foreach($files as $file){

                $f = $fileService->save_media($id, $file['base64'], "files", $file["name"]);
    
                if(!$f){
                    return response()->json([
                        'message' => 'Error adding files to media',
                    ], 400);
                }
            }
    
            $files = File::where('media_id', $id)->get();
            $fileResource = FileResource::collection($files);
    
            return response()->json([
                'message' => 'Files added to media successfully',
                'files' => $fileResource
            ], 200);
        
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Error updating media',
                'error' => $e->getMessage()
            ], 400);
        }

    }

    public function removeFile($id){
        $file = File::find($id);

        if(!$file){
            return response()->json([
                'message' => 'File not found',
            ], 404);
        }

        $file->delete();
        Storage::delete($file->path);

        $files = File::where('media_id', $file->media_id)->get();
        $fileResource = FileResource::collection($files);

        return response()->json([
            'message' => 'File removed successfully',
            'files' => $fileResource
        ], 200);
    }


    public function get_public_file($id)
    {
        $file = File::find($id);


        if (!$file) {
            return response()->json([
                'message' => 'File not found',
            ], 404);
        }

        $file_path = Storage::path($file->path);
        $app_url = config('app.url') ;
        $img_str_path = str_replace($app_url, public_path(), $file_path);
        if (!File::exists($img_str_path)) {
            abort(404);
        }

        // dd($img_str_path);
        return response()->file($img_str_path);
    }

    // create destroy function
    public function destroy($id)
    {
        $media = Media::find($id);

        if (!$media) {
            return response()->json([
                'message' => 'Media not found',
            ], 404);
        }

        $media->delete();

        return response()->json([
            'message' => 'Media deleted successfully',
        ], 200);
    }

    public function paginated($filters = [
        'page' => 1,
        'per_page' => 10,
        'filter' => null,
        'search' => null,
        'sortBy' => null,
        'sortDir' => null
    ]) {
        $data = Media::whereNotNull('created_by')
            ->when($filters['search'] && $filters['filter'], function ($query) use ($filters) {
                if ($filters['filter'] === 'name') {
                    return $query->where('name', 'like', "%{$filters['search']}%");
                } elseif ($filters['filter'] === 'email') {
                    return $query->where('email', 'like', "%{$filters['search']}%");
                }
            })
            ->when($filters['sortBy'], function ($query) use ($filters) {
                return $query->orderBy($filters['sortBy'], $filters['sortDir']);
            })
            ->paginate($filters['per_page'], ['*'], 'page', $filters['page']);

        return MediaResource::collection($data);
    }
}