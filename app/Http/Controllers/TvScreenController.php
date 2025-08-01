<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Http\Requests\TvScreenRequest;
use App\Http\Resources\TvScreenResource;
use App\Models\ScheduleSlots;
use App\Models\ScheduleSlotsTime;
use App\Models\Timezones;
use App\Models\TvScreen;
use App\Models\User;
use App\Services\UserService;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class TvScreenController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function registerTv(Request $request, $id){
        $tvscreen = TvScreen::where('id', $id)->whereNull('device_id')->first();
        if ($tvscreen) {
            $tvscreen->device_id = $request->deviceId;
            $tvscreen->save();
            return response()->json([
                'message' => 'TV Screen successfully registered',
                'tvscreen' => $tvscreen
            ], 201);
        }

        return response()->json([
            'message' => 'TV Screen already registered',
        ], 404);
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

        if ($user_type === 'Promoter') {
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
        } else if ($user_type === 'Advertiser') {
            $tvscreens = TvScreen::with('playlist')
                ->withCount('scheduleSlots')
                ->when($request->filterBy == 'location', function ($query) use ($q) {
                    return $query->where(function($query) use ($q) {
                        $query->orWhere('address', 'like', '%' . $q . '%')
                            ->orWhere('city', 'like', '%' . $q . '%')
                            ->orWhere('state', 'like', '%' . $q . '%')
                            ->orWhere('country', 'like', '%' . $q . '%');
                    });
                })
                ->when($request->filterBy == 'status', function ($query) use ($q) {
                    if (strtolower($q) === 'active') {
                        return $query->where('status', "1");
                    } else if (strtolower($q) === 'inactive') {
                        return $query->where('status', "0");
                    }
                })
                ->where('setup', 'Public')
                ->where('status', '!=', "-1")
                ->when(empty($request->filterBy), function ($query) {
                    // return $query->orderBy('schedule_slots_count', 'desc');
                    return $query->orderBy('address', 'asc');
                }, function ($query) use ($request) {
                    if($request->filterBy == 'location') {
                        return $query->orderBy('address', 'asc');
                    } else {
                        return $query->orderBy($request->filterBy, 'asc');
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

    public function getAvailableTvScreens(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'country' => 'required_with:state|string',
                'state' => 'required_with:city|string',
                'city' => 'nullable|string',
            ]);
    
            $user = $request->user();
            $now = Carbon::now();
            $tomorrow = Carbon::tomorrow();
            $tvscreens = TvScreen::with(['scheduleSlots' => function($query) use ($now, $tomorrow) {
                    return $query->where('date', $tomorrow->format('Y-m-d'));
                }])
                ->where('status', "1")
                ->where('setup', 'Public')
                ->where(function($query) use ($tomorrow) {
                    $startTime = ['00:00', '03:00', '06:00', '09:00', '12:00', '15:00', '18:00', '21:00'];

                    foreach ($startTime as $time) {
                        $query->orWhereDoesntHave('scheduleSlots', function ($query) use ($tomorrow, $time) {
                            $query->where('date', '=', $tomorrow->format('Y-m-d'))
                                  ->where('start_time', '=', $time);
                        });
                    }
                })
                ->when(@$validatedData['country'], function ($query, $country) {
                    return $query->where('country', $country);
                })
                ->when(@$validatedData['state'], function ($query, $state) {
                    return $query->where('state', $state);
                })
                ->when(@$validatedData['city'], function ($query, $city) {
                    return $query->where('city', $city);
                })
                ->paginate($request->per_page ?? 10);
    
            return TvScreenResource::collection($tvscreens);
        } catch (Exception $th) {
            return response()->json([
                'message' => 'Error occurred while fetching TV screens',
                'error' => $th->getMessage(),
            ], 500);
        }
    }

    public function showAllTvScreens()
    {
        $tvscreens = TvScreen::all();

        $tvscreenResource = TvScreenResource::collection($tvscreens);

        return response()->json($tvscreenResource);
    }

    public function store(TvScreenRequest $request)
    {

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

        $count_tv_screen = TvScreen::where(function ($query) use ($user, $userIds) {
            $query->where('created_by', $user->id)
                  ->orWhereIn('created_by', $userIds);
        
            if ($user->created_by !== null) {
                $query->orWhere('created_by', $user->created_by);
            }
        })->count();

        if ($permission->original["register_tv_screen"] <= $count_tv_screen) {
            return response()->json([
                    'message' => 'Your subscription plan allows only '. $count_tv_screen .' TV screen',
            ], 403);
        }

        // $tvscreen = TvScreen::create($request->validated());
        // $find = TvScreen::where('device_id', $request->device_id)->first();
        // if ($find) {
        //     return response()->json([
        //         'message' => 'Device already have a TV screen!',
        //         'status' => false
        //     ], 400);
        // }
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
        $new_tvscreen->play_with = $request->play_with;
        $new_tvscreen->link_id = $request->link_id;
        $new_tvscreen->playlist_id = $request->playlist_id;
        $new_tvscreen->latitude = $request->latitude;
        $new_tvscreen->longitude = $request->longitude;
        $new_tvscreen->timezone = $request->timezone;
        $new_tvscreen->created_by = Auth::id();
        $new_tvscreen->tv_from = $request->tv_from;
        $new_tvscreen->business_type = $request->business_type;

        if ($new_tvscreen->save()) {
            return response()->json([
                'message' => 'TV Screen created successfully',
                'tvscreen' => $new_tvscreen
            ], 201);
        }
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

    public function destroy($id)
    {
        $tvscreen = TvScreen::find($id);

        if (!$tvscreen) {
            return response()->json([
                'message' => 'TV Screen not found',
            ], 404);
        }

        DB::table('tv_screens')->whereRaw("id = ?", [$id])->delete();


        // $tvscreen->delete();

        return response()->json([
            'message' => 'TV Screen deleted successfully',
        ], 200);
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


    public function getTvScreenDetails($uuid) {
        try {
            $tvscreen = TvScreen::with('link')->where('device_id', $uuid)->first();

            if($tvscreen) {
                $response = [
                    "tv_id" => $tvscreen->id,
                    "device_id" => $tvscreen->device_id,
                    "playlist_id" => $tvscreen->playlist_id,
                    "size" => $tvscreen->size,
                ];

                if ($tvscreen->link !== null) {
                    $response["link"] = $tvscreen->link->url;
                }
    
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

    public function getTvByLocation (Request $request) 
    {
        try {
            $user = $request->user();
            $user_type = $user?->user_types?->user_type ?? null;
            $country = $request->country;
            $state = $request->state;
            $city = $request->city;
            $tv_from = $request->tv_from;
    
            $tvs = TvScreen::when($tv_from, function ($query, $tv_from) {
                return $query->where('tv_from', $tv_from);
            })
            ->when($country, function ($query, $country) {
                return $query->where('country', $country);
            })
            ->when($state, function ($query, $state) {
                return $query->where('state', $state);
            })
            ->when($city, function ($query, $city) {
                return $query->where('city', $city);
            })
            ->whereNotNull('device_id');

            if ($user_type == 'Advertiser') {
                $tvs = $tvs->where('setup', 'Public');
            }
            
            $tvs = $tvs->get();

            $tvscreenResource = TvScreenResource::collection($tvs);
    
            return response()->json($tvscreenResource);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage());
    
        }
    }

    public function getTvByTimezone (Request $request) 
    {

        $timezone = Timezones::query()
            ->when($request->filled('name'), fn ($q) =>
                $q->where('name', $request->input('name'))
            )
            ->where('country_code', $request->input('country_code'))
            ->first();

        return response()->json($timezone);

    }

    public function getTvBySource (Request $request) 
    {
        try {
        
            $tv_from = $request->tv_from;

            $tvs = TvScreen::when($tv_from, function ($query, $tv_from) {
                return $query->where('tv_from', $tv_from);
            })
            ->whereNotNull('device_id')
            ->get();
    
            return response()->json($tvs);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage());
    
        }
    }

    public function listTimeSlotsWithAdsByTv(Request $request)
    {
        $requestedDate = $request->date;
        $requestedTv = $request->tv_id;


        if (!empty($requestedDate)) {
            // $requestedTvsArr = explode(',', $requestedTvs);

        $scheduleSlots = ScheduleSlotsTime::where('date', $requestedDate)
            ->where('tv_screen_id', $requestedTv)
            ->where('scheduled_time_slots.status', '1') 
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
    
    public function search(Request $request)
    {
        $user = $request->user();
        $user_type = $user?->user_types?->user_type ?? null;
        $q = $request->q;
        $filterBy = $request->filterBy ?? 'location';

        if ($user_type === 'Promoter') {
            $tvscreens = TvScreen::with('playlist')
                ->when($filterBy === 'location', function ($query) use ($q) {
                    return $query->where('address', 'like', '%' . $q . '%');
                })
                ->where('created_by', $user->id)
                ->limit(10)
                ->get();
        } else if ($user_type === 'Advertiser') {
            $tvscreens = TvScreen::with('playlist')
                ->when($filterBy === 'location', function ($query) use ($q) {
                    return $query->where('address', 'like', '%' . $q . '%');
                })
                ->where('setup', '!=', 'Public')
                ->limit(10)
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

    public function getLocationGraph($option = null)
    {
        $user = Auth::user();
        $user_type = $user?->user_types?->user_type ?? null;
        $now = Carbon::now();
        $tvscreens = TvScreen::selectRaw('country, count(*) as count')
            ->where('created_by', $user->id)
            ->whereHas('scheduleSlots', function ($query) use ($now) {
                $query->whereBetween('date', [$now->copy()->subMonths(3)->format('Y-m-d'), $now->format('Y-m-d')]);
            })
            ->groupBy('country')
            ->get();


        if ($option == 'download') {
            $reportData = [
                $tvscreens->toArray()
            ];

            return Excel::download(new ReportExport($reportData, ['Country', 'Count']), 'analytics-report.csv', \Maatwebsite\Excel\Excel::CSV, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="analytics-report.csv"',
            ]);
        }

        return response()->json($tvscreens);
    }

    public function get_analytics()
    {
        $userId = Auth::id();
        $now = Carbon::now();
        $day = $now->format('l');
        $hour = $now->format('H:i');
        $live = ScheduleSlotsTime::where('start_time', '<=', $hour)
                ->where('end_time', '>=', $hour)
                ->whereHas('slot', function ($query) use ($day, $userId) {
                    // $query->where('schedule_days', 'like', "%$day%");
                    $query->where('created_by', $userId);
                })
                ->count();
        $data = TvScreen::selectRaw('count(distinct playlist_id) as count')
            ->where('created_by', $userId)
            ->get();

        return response()->json([
            ['type' => 'playlist', 'count' => $data[0]['count']],
            ['type' => 'advanced', 'count' => 0],
            ['type' => 'live', 'count' => $live]
        ]);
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
        $currentTime = Carbon::now()->format('H:i');

        $playing = ScheduleSlotsTime::where(function ($query) use ($currentTime) {
            //Slot within the same day (end_time is greater than start_time)
            $query->where('start_time', '<=', $currentTime)
                ->where('end_time', '>', $currentTime)
                ->where('end_time', '>', DB::raw('start_time')); // Ensures end_time is not 00:00 of the same day start
        })
        ->orWhere(function ($query) use ($currentTime) {
            // Slot crosses midnight (end_time is less than start_time, meaning it wraps around)
            $query->where('start_time', '<=', $currentTime)
                ->where('end_time', '00:00')
                ->orWhere('end_time', '<=', $currentTime) // Ends on the next day, but could be earlier than current time if current time is very early morning
                ->where('start_time', '>', DB::raw('end_time')); // Ensures it's an overnight slot (e.g., 21:00 to 00:00)
        })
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
    
    public function getScheduledTVScreens(Request $request)
    {
        $user = $request->user();
        $search = $request->search;
        $user_type = $user?->user_types?->user_type ?? null;
        $tvscreens = [];

        if ($user_type === 'Promoter') {
            $tvscreens = TvScreen::where('created_by', $user->id)
                ->whereHas('scheduleSlots', function ($query) {
                    $dayName = Carbon::now()->format('l');
                    $dayName = strtolower($dayName);
                    // $query->where('schedule_days', 'like', "%$dayName%");
                })
                ->get();
        } else if ($user_type === 'Advertiser') {
            $tvscreens = TvScreen::whereHas('scheduleSlots', function ($query) {
                    $now = Carbon::now()->format('Y-m-d');
                    $query->where('date', '>=', $now);
                })
                ->when($search, function ($query, $search) {
                    $query->whereHas('scheduleSlots', function ($query) use ($search) {
                        $query->whereHas('slot', function ($query) use ($search) {
                            $query->where('slot_name', 'like', '%' . $search . '%');
                        });
                    });
                })
                ->get();
        }

        $tvscreenResource = TvScreenResource::collection($tvscreens);

        if (!$tvscreens) {
            return response()->json([
                'message' => 'TV Screens not found',
            ], 404);
        }

        return response()->json($tvscreenResource);
    }
}
