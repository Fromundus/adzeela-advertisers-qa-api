<?php

namespace App\Http\Controllers;

use App\Http\Resources\PlaylistResource;
use App\Models\Playlist;
use App\Models\PlaylistFile;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\TvScreen;
use App\Models\User;
use App\Services\UserService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class PlaylistController extends Controller
{

    private $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->search;

        if($user->created_by) {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        } else {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        }
        
        // Get the 'orientation' query parameter and convert to lowercase
        $orientation = strtolower($request->query('orientation')); // Default value can be set here
        if ($orientation) {
            $playlists = Playlist::where('setup', $orientation)
                ->where(function ($query) use ($user, $userIds) {
                    $query->where('created_by', $user->id)
                        ->orWhereIn('created_by', $userIds);
        
                    if ($user->created_by !== null) {
                        $query->orWhere('created_by', $user->created_by);
                    }
                })
                ->whereNotNull('created_by')
                ->with('playlist_files')
                ->orderBy('updated_at', 'desc')
                ->get();
        } else {
            $playlists = PlaylistResource::collection(
                Playlist::where(function ($query) use ($user, $userIds) {
                    $query->where('created_by', $user->id)
                        ->orWhereIn('created_by', $userIds);
        
                    if ($user->created_by !== null) {
                        $query->orWhere('created_by', $user->created_by);
                    }
                })
                ->when($search, function ($query, $search) {
                    return $query->where('name', 'like', '%' . $search . '%');
                })
                ->whereNotNull('created_by')
                ->orderBy('updated_at', 'desc')
                ->get()
            );
        }


        $playlistResource = PlaylistResource::collection($playlists);

        return PlaylistResource::collection($playlistResource);
    }

    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $user = $this->userService->show(Auth::id()); 
            $user_email = $user->email;

            if($user->created_by) {
                $userAdmin = User::where('created_by', $user->created_by)->first();
                $user_email = $userAdmin->email;
            }

            if($user->created_by) {
                $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
            } else {
                $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
            }


            $permission = $this->userService->permissions($user_email); 

            $count_playlist = Playlist::where(function ($query) use ($user, $userIds) {
                $query->where('created_by', $user->id)
                    ->orWhereIn('created_by', $userIds);
            
                if ($user->created_by !== null) {
                    $query->orWhere('created_by', $user->created_by);
                }
            })->count();

            if ($permission->original["additional_playlist"] <= $count_playlist) {
                return response()->json([
                        'message' => 'Your subscription plan allows only '. $count_playlist .' playlist',
                ], 403);
            }


            $new_playlist = new Playlist;
            $new_playlist->name = $request->name;
            $new_playlist->setup = $request->setup;
            $new_playlist->created_by = Auth::id();


            if ($new_playlist->save()) {
                // add files to playlist
                // $playlist_files =
                $files = $request->media_files;

                if (is_string($files)) {
                    $files = json_decode($files, true);
                }

                if (!is_array($files)) {
                    throw new Exception('Invalid data type for media_files');
                }

                foreach ($files as $file) {
                    $new_playlist_file = new PlaylistFile;
                    $new_playlist_file->playlist_id = $new_playlist->id;
                    $new_playlist_file->file_id = $file['id'];
                    $new_playlist_file->save();
                }

                DB::commit();

                $playlistResource = new PlaylistResource($new_playlist);

                return response()->json([
                    'message' => 'Playlist created successfully',
                    'playlist' => $playlistResource
                ], 201);
            }
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Error creating playlist',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {

        $playlist = Playlist::with('playlist_files')->where('id', $id)->first();

        if (!$playlist) {
            return response()->json([
                'message' => 'Playlist not found'
            ], 404);
        }

        $playlistResource = new PlaylistResource($playlist);

        return $playlistResource;
    }

    public function showPlaylistMedia(Request $request, $id, $tv_id, $device_id)
    {
        // $this->updateTvScreenStatus($tv_id, "1");

        // Get the 'orientation' query parameter
        $allow = $request->query('allow'); // Default value can be set here

        if (!$allow) {
            $find_tv = TvScreen::where('device_id', $device_id)->where("id", $tv_id)->first();
            if (!$find_tv) {
                return response()->json([
                    'message' => 'Unauthorized device. Please register your TV.'
                ], 400);
            }
        }


        $playlist = Playlist::with('playlist_files')->where('id', $id)->first();

        if (!$playlist) {
            return response()->json([
                'message' => 'Playlist not found'
            ], 404);
        }

        $playlistResource = new PlaylistResource($playlist);

        return $playlistResource;
    }

    public function updateTvScreenStatus(Request $request)
    {
        try {
            $tv_id = $request->tv_id;
            $tvscreen = TvScreen::find($tv_id);
            $tvscreen->status = "1";
            $tvscreen->last_active_datetime = Carbon::now();

            $tvscreen->save();

            return response()->json([
                'message' => 'Successful Update'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Updating tv status failed'
            ], 500);
        }
    }

    public function updatePlaylistFiles(Request $request, $id) {
        $files = $request->media_files ?? [];

        foreach ($files as $file) {
            PlaylistFile::create([
                'playlist_id' => $id,
                'file_id' => $file['id'],
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            // Validate request data
            $validatedData = $request->validate([
                'name' => 'required|string',
                'setup' => 'required|string',
                'media_files' => 'sometimes|array',
                'media_files.*.id' => 'required|integer|exists:files,id',
            ]);

            // Find the playlist by ID
            $playlist = Playlist::find($id);
            if (!$playlist) {
                return response()->json([
                    'message' => 'Playlist not found'
                ], 404);
            }

            $playlist->name = $validatedData['name'];
            $playlist->setup = $validatedData['setup'];
            $playlist->save();

            PlaylistFile::where('playlist_id', $playlist->id)->delete();

            $files = $validatedData['media_files'] ?? [];

            foreach ($files as $file) {
                PlaylistFile::create([
                    'playlist_id' => $playlist->id,
                    'file_id' => $file['id'],
                ]);
            }

            DB::commit();

            $playlistResource = new PlaylistResource($playlist);
            return response()->json([
                'message' => 'Playlist updated successfully',
                'playlist' => $playlistResource
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error updating playlist',
                'error' => $e->getMessage()
            ], 400);
        }
    }


    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $playlist = Playlist::find($id);
            if (!$playlist) {
                return response()->json([
                    'message' => 'Playlist not found'
                ], 404);
            }

            PlaylistFile::where('playlist_id', $id)->delete();

            $playlist->delete();

            DB::commit();

            return response()->json([
                'message' => 'Playlist deleted successfully'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error deleting playlist',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
