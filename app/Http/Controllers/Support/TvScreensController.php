<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\TvScreenResource;
use App\Models\ScheduleSlots;
use App\Models\TvScreen;
use Exception;
use Illuminate\Http\Request;

class TvScreensController extends Controller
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
        
        try {
            $data = TvScreen::with('playlist')
                ->when($search && $filter, function ($query) use ($search, $filter) {
                    if ($filter === 'name') {
                        return $query->where('name', 'like', "%{$search}%");
                    } elseif ($filter === 'address') {
                        return $query->where('address', 'like', "%{$search}%");
                    }
                })
                ->when($sortBy, function ($query) use ($sortBy, $sortDir) {
                    return $query->orderBy($sortBy, $sortDir);
                })
                ->paginate($perPage, ['*'], 'page', $page);
    
            return TvScreenResource::collection($data);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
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
        $tvscreen = TvScreen::with('playlist')->find($id);

        $tvscreenResource = new TvScreenResource($tvscreen);

        if (!$tvscreen) {
            return response()->json([
                'message' => 'TV Screen not found',
            ], 404);
        }

        return response()->json($tvscreenResource);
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

    public function getAllAdsByTvScreen($tv_screen_id){
        $scheduleslots = ScheduleSlots::all();
        $displatTvScreens = [];

        foreach($scheduleslots as $scheduleslot) {
            $array = explode(',', $scheduleslot->tv_screen_id);
            foreach ($array as $key => $value) {
                if($tv_screen_id === $value){
                    $displatTvScreens[] = [
                        'slot_name' => $scheduleslot->slot_name,
                        // 'schedule_days' => $scheduleslot->schedule_days,
                        'schedule_type' => $scheduleslot->schedule_type,
                        'tv_screen_id' => $value,
    
                    ];
                }
            }
        }

        return $displatTvScreens;
    }
}
