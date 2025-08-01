<?php

namespace App\Http\Controllers\Lite;

use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\TvScreenRequest;
use App\Http\Resources\TvScreenResource;
use App\Models\ScheduleSlots;
use App\Models\ScheduleSlotsTime;
use App\Models\TvScreen;
use App\Models\User;
use App\Services\UserService;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class TvScreenLiteController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function store(TvScreenRequest $request)
    {
        $user = $this->userService->show(Auth::id());

        $count_tv_screen = TvScreen::where('created_by', $user->id)->count();
        
        if($user->user_type_id === 4){
            if($count_tv_screen === 2){
                return response()->json([
                    'message' => 'Your can only add 2 TV screens',
                ], 403);
            } else {
                $new_tvscreen = new TvScreen;
                $new_tvscreen->name = $request->name;
                // $new_tvscreen->location = $request->location;
                $new_tvscreen->address = $request->address;
                $new_tvscreen->zip_code = $request->zip_code;
                $new_tvscreen->setup = $request->setup;
                $new_tvscreen->size = $request->size;
                $new_tvscreen->country = $request->country;
                $new_tvscreen->state = $request->state;
                $new_tvscreen->city = $request->city;
                $new_tvscreen->price = $request->price;
                // $new_tvscreen->play_with = $request->play_with;
                $new_tvscreen->link_id = $request->link_id;
                $new_tvscreen->playlist_id = $request->playlist_id;
                $new_tvscreen->latitude = $request->latitude;
                $new_tvscreen->longitude = $request->longitude;
                $new_tvscreen->created_by = Auth::id();
                $new_tvscreen->tv_from = $request->tv_from;
        
                if ($new_tvscreen->save()) {
                    return response()->json([
                        'message' => 'TV Screen created successfully',
                        'tvscreen' => $new_tvscreen
                    ], 201);
                }
            }
        } else {
            return response()->json([
                'message' => 'Tangina mo!',
            ], 403);
        }
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $search = $request->search;

        if($user->created_by) {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        } else {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        }
        $user_type = $user?->user_types?->user_type ?? null;
        $q = $request->q;

        if ($user_type === 'Lite') {
            $tvscreens = TvScreen::with('playlist')
                ->when($request->filterBy == 'location', function ($query) use ($q) {
                    return $query->where('address', 'like', '%' . $q . '%');
                })
                ->when($request->filterBy == 'status', function ($query) use ($q) {
                    if (strtolower($q) === 'active') {
                        return $query->where('status', "1");
                    } else if (strtolower($q) === 'inactive') {
                        return $query->where('status', "0");
                    }
                })
                ->when($search, function ($query, $search) {
                    return $query->where('name', 'like', '%' . $search . '%');
                })
                ->where(function ($query) use ($user, $userIds) {
                    $query->where('created_by', $user->id)
                        ->orWhereIn('created_by', $userIds);
            
                    if ($user->created_by !== null) {
                        $query->orWhere('created_by', $user->created_by);
                    }
                })
                ->when(empty($request->filterBy), function ($query) {
                    return $query->orderBy('created_at', 'desc');
                }, function ($query) use ($request) {
                    if($request->filterBy == 'location') {
                        return $query->orderBy('address', 'asc');
                    } else {
                        return $query->orderBy('created_at', 'asc');
                    }
                })
                ->get();
        } else {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        if (!$tvscreens) {
            return response()->json([
                'message' => 'TV Screen not found',
            ], 404);
        }
    
        $tvscreenResource = TvScreenResource::collection($tvscreens);

        return response()->json($tvscreenResource);
    }

    public function show($id)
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

    public function getAllAdsByTvScreen($tv_screen_id){
        $scheduleslots = ScheduleSlots::with('timeSlots')->get();
        $displatTvScreens = [];

        foreach($scheduleslots as $scheduleslot) {
            $array = explode(',', $scheduleslot->tv_screen_id);
            foreach ($array as $key => $value) {
                if($tv_screen_id === $value){
                    $timeSlotsString = '';
                    if ($scheduleslot->timeSlots->isNotEmpty()) {
                        $times = [];
                        foreach ($scheduleslot->timeSlots as $timeSlot) {
                            try {
                                $startTime = new DateTime($timeSlot->start_time);
                                $endTime = new DateTime($timeSlot->end_time);
                                $times[] = $startTime->format('g:i A') . '-' . $endTime->format('g:i A');
                            } catch (\Exception $e) {
                                // Handle potential errors with date/time parsing
                                $times[] = 'Invalid Time';
                            }
                        }
                        $timeSlotsString = implode(', ', $times);
                    }
        
                    $displatTvScreens[] = [
                        'slot_name' => $scheduleslot->slot_name,
                        // 'schedule_days' => $scheduleslot->schedule_days . " (" . $timeSlotsString . ")",
                        'schedule_type' => $scheduleslot->schedule_type,
                        'tv_screen_id' => trim($value),
                    ];
                }
            }
        }

        return $displatTvScreens;
    }

    public function listTimeSlotsWithAdsByTv(Request $request)
    {
        $requestedDate = $request->date;
        $requestedTv = $request->tv_id;


        if (!empty($requestedDate)) {
            // $requestedTvsArr = explode(',', $requestedTvs);

        $scheduleSlots = ScheduleSlotsTime::where('date', $requestedDate)
            ->where('tv_screen_id', $requestedTv)
            ->join('scheduled_slots', 'scheduled_time_slots.schedule_id', '=', 'scheduled_slots.id')
            ->select('scheduled_time_slots.*', 'scheduled_slots.slot_name')
            ->get();

        $groupedSchedule = $scheduleSlots->groupBy(function ($item) {
            return $item->date . '_' . $item->start_time . '_' . $item->end_time;
        });

        $formattedSchedule = [];

        foreach ($groupedSchedule as $key => $slots) {
            $firstSlot = $slots->first();
            $scheduleEntries = $slots->map(function ($slot) {
                return [
                    'id' => $slot->id,
                    'slot_name' => $slot->slot_name,
                ];
            })->all();

            $formattedSchedule[] = [
                'date' => $firstSlot->date,
                'start_time' => $firstSlot->start_time,
                'end_time' => $firstSlot->end_time,
                'ads' => $scheduleEntries,
            ];
        }

        return response()->json($formattedSchedule);


        } 
    }

    public function update(TvScreenRequest $request, $id)
    {
        $tvscreen = TvScreen::find($id);

        if (!$tvscreen) {
            return response()->json([
                'message' => 'TV Screen not found',
            ], 404);
        }

        $tvscreen->update($request->validated());

        return response()->json([
            'message' => 'TV Screen updated successfully',
            'tvscreen' => $tvscreen
        ], 200);
    }

    public function getTvScreenDetails($uuid) {
        try {
            $tvscreen = TvScreen::where('device_id', $uuid)->first();

            if($tvscreen) {
                $userLite = User::where('id', $tvscreen->created_by)->first();

                $response = [
                    "tv_id"=> $tvscreen->id,
                    "device_id"=> $tvscreen->device_id,
                    "playlist_id"=> $tvscreen->playlist_id,
                    "size"=> $tvscreen->size,
                    "owner_id" => $userLite->id,
                ];
    
                return response()->json([
                    "data" => $response,
                    "status" => true,
                ], 200);
            }

            return response()->json([
                "data" => null,
                "status" => false,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => "Invalid request",
            ], 400);
        }   
    }

    public function get_devices_analytics($option = null)
    {
        $userId = Auth::id();
        $data = TvScreen::selectRaw('status, count(status) as count')
            ->where('created_by', $userId)
            ->groupBy('status')->get()->toArray();
        $offline = 0;
        $online = 0;
        $need_attention = 0;
        $playing = ScheduleSlotsTime::where('start_time', '<=', Carbon::now()->format('H:i'))
            ->where('end_time', '>', Carbon::now()->format('H:i'))
            ->whereHas('slot', function ($query) use ($userId) {
                $query->where('created_by', $userId);
            })
            ->count();

        foreach ($data as $key => $value) {
            switch ($value['status']) {
                case -1:
                    $need_attention = $value['count'];
                    break;

                case 0:
                    $offline = $value['count'];
                    break;
                
                case 1:
                    $online = $value['count'];
                    break;
            }
        }

        if ($option == 'download') {
            $reportData = [
                ['Online', (string) $online],
                ['Offline', (string) $offline],
                ['Need Attention', (string) $need_attention],
                ['Playing', (string) $playing]
            ];

            return Excel::download(new ReportExport($reportData), 'analytics-report.csv', \Maatwebsite\Excel\Excel::CSV, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="analytics-report.csv"',
            ]);
        }

        return response()->json([
            ['type' => 'online', 'count' => $online],
            ['type' => 'offline', 'count' => $offline],
            ['type' => 'need_attention', 'count' => $need_attention],
            ['type' => 'playing', 'count' => $playing]
        ]);
    }

    public function destroy($id)
    {
        $tvscreen = TvScreen::find($id);

        if (!$tvscreen) {
            return response()->json([
                'message' => 'TV Screen not found',
            ], 404);
        }

        $tvscreen->delete();

        return response()->json([
            'message' => 'TV Screen deleted successfully',
        ], 200);
    }

}
