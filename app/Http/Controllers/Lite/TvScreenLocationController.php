<?php

namespace App\Http\Controllers\Lite;

use App\Http\Controllers\Controller;
use App\Models\TvScreenLocationHistory;
use Illuminate\Http\Request;

class TvScreenLocationController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'tv_screen_id' => 'required',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $last = TvScreenLocationHistory::where('tv_screen_id', $request->tv_screen_id)->latest('created_at')->first();

        if ($last && now()->diffInSeconds($last->created_at) < 60) {
            return response()->json(['skipped' => true]);
        }

        $location = new TvScreenLocationHistory();
        $location->tv_screen_id = $request->tv_screen_id;
        $location->latitude = $request->latitude;
        $location->longitude = $request->longitude;
        $location->save();

        return response()->json(['message' => 'Location stored successfully'], 200);
    }
}
