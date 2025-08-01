<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Http\Requests\FileRequest;
use App\Http\Resources\FileResource;
use App\Models\File;
use App\Models\Media;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class FileController extends Controller
{

    private $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }
       

    public function index()
    {
        $user = Auth::user();
        if($user->created_by) {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        } else {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        }        
        $files = DB::table('files')
        ->join('medias', 'files.media_id', '=', 'medias.id')
        ->where(function ($query) use ($user, $userIds) {
            $query->where('medias.created_by', $user->id)
                ->orWhereIn('medias.created_by', $userIds);
    
            if ($user->created_by !== null) {
                $query->orWhere('medias.created_by', $user->created_by);
            }
        })
        ->select('files.*')
        ->get();
        $fileResource = FileResource::collection($files);

        return response()->json($fileResource);
    }

    public function show($id)
    {
        $file = File::find($id);

        if (!$file) {
            return response()->json([
                'message' => 'File not found',
            ], 404);
        }

        return response()->json($file);
    }

    public function update(FileRequest $request, $id)
    {
        $file = File::find($id);

        if (!$file) {
            return response()->json([
                'message' => 'File not found',
            ], 404);
        }

        $validated = $request->validated();

        $file->update($validated);

        return response()->json([
            'message' => 'File updated successfully',
            'file' => $file
        ], 200);
    }

    public function destroy($id)
    {
        $file = File::find($id);

        if (!$file) {
            return response()->json([
                'message' => 'File not found',
            ], 404);
        }

        Storage::disk('public')->delete($file->path);
        $file->delete();

        return response()->json([
            'message' => 'File deleted successfully',
        ], 200);
    }

    public function get_file_by_file_type(Request $request)
    {
        $type = $request->type;
        $user = Auth::user();
        if($user->created_by) {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        } else {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        }    
        
        $files = DB::table('files')
        ->join('medias', 'files.media_id', '=', 'medias.id')
        ->when($type !== null, function ($query) use ($type) {
            return $query->where('files.type', rtrim($type, 's'));
        })
        ->where(function ($query) use ($user, $userIds) {
            $query->where('medias.created_by', $user->id)
                ->orWhereIn('medias.created_by', $userIds);
    
            if ($user->created_by !== null) {
                $query->orWhere('medias.created_by', $user->created_by);
            }
        })
        ->select('files.*')
        ->get();

        $fileResource = FileResource::collection($files);

        return response()->json($fileResource);
    }

    public function get_file_by_type($type, Request $request)
    {
        $user = Auth::user();
        $search = $request->search;
        if($user->created_by) {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        } else {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        }        
        
        $files = DB::table('files')
        ->join('medias', 'files.media_id', '=', 'medias.id')
        ->where('files.type', $type)
        ->where(function ($query) use ($user, $userIds) {
            $query->where('medias.created_by', $user->id)
                ->orWhereIn('medias.created_by', $userIds);
    
            if ($user->created_by !== null) {
                $query->orWhere('medias.created_by', $user->created_by);
            }
        })
        ->when($search, function ($query, $search) {
            return $query->where('files.name', 'like', '%' . $search . '%');
        })
        ->whereNotNull('medias.created_by')
        ->select('files.*')
        ->get();

        $fileResource = FileResource::collection($files);

        return response()->json($fileResource);
    }

    public function get_analytics($option = null) {
        $userId = Auth::id();
        $data = File::select('type', File::raw('count(*) as count'))
            ->whereHas('media', function ($query) use ($userId) {
                $query->where('created_by', $userId);
            })
            ->groupBy('type')->get();
        $image = 0;
        $video = 0;

        foreach ($data as $key => $value) {
            switch ($value['type']) {
                case 'image':
                    $image = $value['count'];
                    break;

                case 'video':
                    $video = $value['count'];
                    break;
            }
        }

        if ($option == 'download') {
            $reportData = [
                ['Image', $image],
                ['Video', $video],
            ];

            return Excel::download(new ReportExport($reportData), 'analytics-report.csv', \Maatwebsite\Excel\Excel::CSV, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="analytics-report.csv"',
            ]);
        }

        return response()->json([
            ['type' => 'image', 'count' => $image],
            ['type' => 'video', 'count' => $video]
        ]);

        return response()->json($data);
    }
}
