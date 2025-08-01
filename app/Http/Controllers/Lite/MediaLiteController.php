<?php

namespace App\Http\Controllers\Lite;

use App\Http\Controllers\Controller;
use App\Http\Resources\FileLiteResource;
use App\Http\Resources\FileResource;
use App\Models\File;
use App\Models\TvScreen;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MediaLiteController extends Controller
{
    public function showPlaylistMedia(Request $request, $tv_id, $device_id)
    {
        $this->updateTvScreenStatus($tv_id, "1");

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


        // $playlist = Playlist::with('playlist_files')->where('id', $id)->first();

        // if (!$playlist) {
        //     return response()->json([
        //         'message' => 'Playlist not found'
        //     ], 404);
        // }

        // $playlistResource = new PlaylistResource($playlist);

        return [];
    }

    public function get_files_via_media(Request $request, $owner_id)
    {
        // Retrieve the array from the request
        $ids = $request->all();
        // Fetch all files where media_id is in the array
        $files = File::whereIn('media_id', $ids)->get();

        $user = User::where('id', $owner_id)->with('litedetails')->with('qrcodes')->first();

        $license = [
            'name' => $user->litedetails->license,
            'path' => '/public/' . $user->litedetails->license,
            'displayImage' => config('app.url') . '/lite/image/' . $user->litedetails->license,
            'type' => 'image',
            'orientation' => 'portrait',
            'carousel' => 'license',
        ];
        
        // Conditionally add selfie_with_license if it's not null
        $selfie_with_license = null;
        if ($user->litedetails->selfie_with_license) {
            $selfie_with_license = [
                'name' => $user->litedetails->selfie_with_license,
                'path' => '/public/' . $user->litedetails->selfie_with_license,
                'displayImage' => config('app.url') . '/lite/image/' . $user->litedetails->selfie_with_license,
                'type' => 'image',
                'orientation' => 'portrait',
                'carousel' => 'license',
            ];
        }
        
        $qrcodes = $user->qrcodes->map(function ($item) {
            $carousel = '';
            
            if($item->label === 'gcash' || $item->label === 'paypal'){
                $carousel = $item->label;
            } else {
                $carousel = 'qrcode';
            }

            return [
                'name' => $item->label,
                'path' => '/public/' . $item->path,
                'displayImage' => config('app.url') . '/lite/image/' . $item->path,
                'type' => 'image',
                'orientation' => 'portrait',
                'carousel' => $carousel,
            ];
        })->toArray();
        
        $ads =  FileLiteResource::collection($files)->toArray(request());

        // Start building the final array
        $data = array_merge(
            $ads,
            [$license],
            $selfie_with_license ? [$selfie_with_license] : [],
            $qrcodes
        );

        return response()->json([
            'message' => 'Testing 123',
            'url' => config('app.url'),
            'ids' => $ids,
            'files' => $data,
        ], 201);
    }

    public function updateTvScreenStatus($tv_id, $status)
    {
        try {
            $tvscreen = TvScreen::find($tv_id);
            $tvscreen->status = $status;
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
}
