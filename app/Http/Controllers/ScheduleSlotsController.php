<?php

namespace App\Http\Controllers;

use App\Http\Resources\FileResource;
use App\Models\ScheduleSlots;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\FileService;
use App\Models\Media;
use App\Http\Resources\ScheduleSlotsResource;
use App\Http\Resources\TvScreenResource;
use App\Models\File;
use App\Models\PlaylistFile;
use App\Models\ScheduleSlotFiles;
use App\Models\ScheduleSlotsTime;
use App\Models\TvScreen;
use App\Models\User;
use App\Services\OrderSummaryService;
use App\Services\PaymentService;
use App\Services\StripePaymentService;
use App\Services\UserBalanceService;
use App\Services\UserService;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ScheduleSlotsController extends Controller
{

    protected $fileService;
    protected $stripePaymentService;
    protected $paymentService;
    protected $userBalanceService;
    protected $userService;
    protected $orderSummaryService;


    public function __construct(UserService $userService, FileService $fileService, StripePaymentService $stripePaymentService, PaymentService $paymentService, UserBalanceService $userBalanceService, OrderSummaryService $orderSummaryService)
    {
        $this->fileService = $fileService;
        $this->stripePaymentService = $stripePaymentService;
        $this->paymentService = $paymentService;
        $this->userBalanceService = $userBalanceService;
        $this->userService = $userService;
        $this->orderSummaryService = $orderSummaryService;
    }


    public function get_files_via_media(Request $request)
    {
        // Retrieve the array from the request
        $ids = $request->all();
        // Fetch all files where media_id is in the array
        $files = File::whereIn('media_id', $ids)->get();
        $data =  FileResource::collection($files);
        return response()->json([
            'message' => 'Testing 123',
            'url' => config('app.url'),
            'ids' => $ids,
            'files' => $data
        ], 201);
    }

    //TODO: refactor
    public function get_scheduled_slots_current_time()
    {
        // $currentTime = Carbon::now('Asia/Manila')->format('H:i');

        $nowUtc = Carbon::now('UTC');

        $dbDateRangeStart = $nowUtc->copy()->subDays(1)->format('Y-m-d');

        $dbDateRangeEnd = $nowUtc->copy()->addDays(1)->format('Y-m-d');

        // if($currentTime >= '21:00'){
        //     $scheduledSlots = DB::table('scheduled_slots')
        //         ->join('scheduled_time_slots', 'scheduled_slots.id', '=', 'scheduled_time_slots.schedule_id')
        //         ->join('tv_screens', 'tv_screens.id', '=', 'scheduled_time_slots.tv_screen_id')
        //         // ->where('scheduled_time_slots.start_time', '<=', $currentTime)
        //         // ->where('scheduled_time_slots.end_time', '=', '00:00')
        //         ->whereBetween('scheduled_time_slots.date', [$dbDateRangeStart, $dbDateRangeEnd])

        //         // ->where('scheduled_time_slots.status', '=', '1')
        //         ->select('scheduled_slots.*', 'tv_screens.timezone')
        //         ->get();
        // } else {
            $scheduledSlots = DB::table('scheduled_slots')
                ->join('scheduled_time_slots', 'scheduled_slots.id', '=', 'scheduled_time_slots.schedule_id')
                ->join('tv_screens', 'tv_screens.id', '=', 'scheduled_time_slots.tv_screen_id')
                // ->where('scheduled_time_slots.start_time', '<=', $currentTime)
                // ->where('scheduled_time_slots.end_time', '>=', $currentTime)
                ->whereBetween('scheduled_time_slots.date', [$dbDateRangeStart, $dbDateRangeEnd])
                // ->where('scheduled_time_slots.date', '=', $currentDate)
                ->where('scheduled_time_slots.status', '=', '1')
                ->select(
                    'scheduled_slots.*',
                    'scheduled_time_slots.date',
                    'scheduled_time_slots.start_time',
                    'scheduled_time_slots.end_time',
                    'tv_screens.timezone'
                )
                ->get();
        // }

        // play based on timezone
        $filteredSlots = $scheduledSlots->filter(function ($slot) use ($nowUtc) {

            if($slot->timezone) {

                $currentTimeInTvScreenTimezone = $nowUtc->copy()->timezone($slot->timezone);
    
                $currentDateInTvScreenTimezone = $currentTimeInTvScreenTimezone->format('Y-m-d');
                $currentTimeFormatH_i = $currentTimeInTvScreenTimezone->format('H:i');
    
                if($slot->start_time >= '21:00'){
    
                    return $slot->date === $currentDateInTvScreenTimezone &&
                        $slot->start_time <= $currentTimeFormatH_i &&
                        $slot->end_time === '00:00';
    
    
                } else {
                    return $slot->date === $currentDateInTvScreenTimezone &&
                        $slot->start_time <= $currentTimeFormatH_i &&
                        $slot->end_time >= $currentTimeFormatH_i;
                }
            }

        });


        $scheduledSlotsWithFiles = $filteredSlots->map(function ($slot) {


            if($slot->start_time >= '21:00'){

                $slot_files = DB::table('schedule_slot_files')
                    ->join('scheduled_time_slots', 'scheduled_time_slots.schedule_id', '=', 'schedule_slot_files.schedule_slot_id')
                    ->where('schedule_slot_id', $slot->id)
                    ->where('scheduled_time_slots.start_time', '<=', $slot->start_time)
                    ->where('scheduled_time_slots.end_time', '=', '00:00')
                    ->where('scheduled_time_slots.date', '=', $slot->date)
                    ->where('scheduled_time_slots.status', '=', '1')
                    ->get();

            } else {
                $slot_files = DB::table('schedule_slot_files')
                ->join('scheduled_time_slots', 'scheduled_time_slots.schedule_id', '=', 'schedule_slot_files.schedule_slot_id')
                ->where('schedule_slot_id', $slot->id)
                ->where('scheduled_time_slots.start_time', '<=', $slot->start_time)
                ->where('scheduled_time_slots.end_time', '>=', $slot->end_time)
                ->where('scheduled_time_slots.date', '=', $slot->date)
                ->where('scheduled_time_slots.status', '=', '1')
                ->get();
            }
            
            $fileIds = $slot_files->pluck('file_id')->toArray();

            $tvIds = $slot_files->pluck('tv_screen_id')->unique()->values()->toArray();
        
            $files = File::whereIn('id', $fileIds)->get();
        
            $slot->files = FileResource::collection($files);


            $slot->tv_screen_id = $tvIds;
        
            return $slot;
        });
        
        return response()->json([
            'message' => 'Testing 123',
            'url' => config('app.url'),
            // 'currentTime' => $currentTime,
            'status' => true,
            'schedule_slots' => $scheduledSlotsWithFiles
        ], 201);

            // return response()->json([
            //     'message' => 'Testing 123',
            //     'url' => config('app.url'),
            //     'currentTime' => $currentTime,
            //     'status' => true,
            //     'schedule_slots' => $scheduledSlots
            // ], 201);

    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->search;

        if($user->created_by) {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        } else {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        }
        $search = $request->search;
        $scheduleslots = ScheduleSlots::with('timeSlots.tvScreen.playlist')->where(function ($query) use ($user, $userIds) {
            $query->where('created_by', $user->id)
                ->orWhereIn('created_by', $userIds);
        
            if ($user->created_by !== null) {
                $query->orWhere('created_by', $user->created_by);
            }
            })
            ->when($search, function ($query, $search) {
                return $query->where('slot_name', 'like', '%' . $search . '%');
            })
            ->orderBy('updated_at', 'desc')
            ->get(); 
    
        return ScheduleSlotsResource::collection($scheduleslots); 
    }

    public function getScheduleTimeSlots(Request $request)
    {
        $requestedDates = $request->dates;
        $requestedTv = $request->tv_id;


        if (!empty($requestedDates)) {
            $requestedDatesArr = explode(',', $requestedDates);
            // $requestedTvsArr = explode(',', $requestedTvs);

            $scheduleSlots = ScheduleSlotsTime::whereIn('date', $requestedDatesArr)
                ->where('tv_screen_id', $requestedTv)
                ->get();

            $formattedSlots = [];
            foreach ($scheduleSlots as $slot) {
                $date = $slot->date;
                $timeSlot = $slot->start_time . ' - ' . $slot->end_time;

                if (!isset($formattedSlots[$date])) {
                    $formattedSlots[$date] = [];
                }

                $formattedSlots[$date][] = [
                    'timeSlot' => $timeSlot,
                    'is_exclusive' => $slot->is_exclusive,
                ];
            }

            $result = [];
            foreach ($formattedSlots as $date => $slotsWithExclusive) {
                $timeSlotCounts = [];
                foreach ($slotsWithExclusive as $item) {
                    $ts = $item['timeSlot'];
                    $timeSlotCounts[$ts] = ($timeSlotCounts[$ts] ?? 0) + 1;
                }

                $result[$date] = [];
                $processedTimeSlots = [];

                foreach ($slotsWithExclusive as $item) {
                    $ts = $item['timeSlot'];
                    $isExclusive = $item['is_exclusive'];
                    $occurrence = $timeSlotCounts[$ts];

                    if (!in_array($ts, $processedTimeSlots)) {
                        $result[$date][$ts] = [
                            'occurrence' => $occurrence,
                            'is_exclusive' => $isExclusive,
                        ];
                        $processedTimeSlots[] = $ts;
                    }
                }
            }

            return response()->json($result);


        } 
    }

    public function show($id)
    {
        $schedule = ScheduleSlots::with('timeSlots', 'tvScreen.playlist')->find($id);
        if (!$schedule) {
            return response()->json(['message' => 'Schedule not found'], 404);
        }
        return new ScheduleSlotsResource($schedule);
    }

    public function tvScreens(Request $request)
    {
        $user = Auth::user();
        $search = $request->search ?? null;
        $filter = $request->filter ?? 'schedule_name';

        $sub = ScheduleSlotsTime::select(['tv_screen_id', 'schedule_id'])
            ->whereHas('slot', function ($query) use ($user, $filter, $search) {
                $query->where('created_by', $user->id);
                $query->when($filter == 'schedule_name' && $search, function ($query) use ($search) {
                    $query->where('slot_name', 'like', '%' . $search . '%');
                });
            })
            ->groupBy('tv_screen_id', 'schedule_id');

        $tvscreens = TvScreen::select([
                'tv_screens.*', 
                'scheduled_time_slots.schedule_id',
            ])
            ->joinSub($sub, 'scheduled_time_slots', function ($join) {
                $join->on('tv_screens.id', '=', 'scheduled_time_slots.tv_screen_id');
            })
            ->when($filter == 'tv_name' && $search, function ($query) use ($search) {
                $query->where('tv_screens.name', 'like', '%' . $search . '%');
            })
            ->paginate();

        $tvscreens->each(function ($tv) {
            $tv->setRelation('schedules', 
                ScheduleSlots::with(['timeSlots' => function ($query) use ($tv) {
                    $query->where('tv_screen_id', $tv->id);
                    $query->orderBy('date', 'asc');
                    $query->orderBy('start_time', 'asc');
                }])
                ->where('id', $tv->schedule_id)
                ->get()
            );
        });

        return TvScreenResource::collection($tvscreens);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create() {}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        // if ($request->scheduleType == 'daily') {
        //     $scheduleType = 'daily';
        //     $scheduler_days = 'monday,tuesday,wednesday,thursday,friday,saturday,sunday';
        // } elseif ($request->scheduleType == 'customize') {
        //     $scheduleType = 'customize';
        //     $scheduler_days = $request->scheduler_days;
        // } else {
        //     $scheduleType = 'daily';
        //     $scheduler_days = 'monday,tuesday,wednesday,thursday,friday,saturday,sunday';
        // }

        if (!empty($request->tvscreenlist)) {
            $encoded = $request->tvscreenlist;
        } else {
            $encoded = '';
        }

        try {
            DB::beginTransaction();
            $new_schedule = new ScheduleSlots;
            $new_schedule->slot_name = $request->name;
            // $new_schedule->tv_screen_id = $encoded;
            $new_schedule->file_type = $request->fileType;
            $new_schedule->schedule_type = 'none';
            // $new_schedule->schedule_days = $request->scheduler_days;
            $new_schedule->created_by = Auth::id();
            // $new_schedule->total_price = $request->total_price;
            $new_schedule->business_type = $request->business_type;
            $new_schedule->is_legal_age = $request->is_legal_age == 'true' ? true : false;

            $new_schedule->save();

            
            // if (!empty($request->selectedMedias)) {
            //     $selected_media_ids = explode(',', $request->selectedMedias);
            //     foreach ($selected_media_ids as $id) {

            //         $scheduler = ScheduleSlots::where('id', $new_schedule->id)->first();
            //         $scheduler->media_id = $id;
            //         $scheduler->update();

            //         $this->saveScheduleSlotFiles($id, $new_schedule->id);

            //     }
            // }

            if (!empty($request->selectedMedias)) {
                $selected_media_ids = explode(',', $request->selectedMedias);
                foreach ($selected_media_ids as $id) {

                    // $scheduler = ScheduleSlots::where('id', $new_schedule->id)->first();
                    // $scheduler->media_id = $id;
                    // $scheduler->update();

                    $this->saveScheduleSlotFiles($id, $new_schedule->id, $id);

                }
            }


            // if (!empty($request->media_files)) {
            //     $files = $request->media_files;
            //     $new_media = new Media;
            //     $new_media->name = $request->name;
            //     $new_media->type = $request->fileType;
            //     $new_media->created_by = Auth::id();

            //     $new_media->save();

            //     foreach ($files as $file) {
            //         $this->fileService->save_media($new_media->id, $file['base64'], $new_media->type, $file["name"]);
            //         $this->saveScheduleSlotFiles($new_media->id, $new_schedule->id);
            //     }
            //     $scheduler = ScheduleSlots::where('id', $new_schedule->id)->first();
            //     $scheduler->media_id = $new_media->id;
            //     $scheduler->update();


            //     // if ($request->timeSlots) {
            //     //     $this->addTimeSlots($request, $new_schedule);
            //     // }
            // }

            if (!empty($request->media_files)) {
                $files = $request->media_files;

                $new_media = new Media;
                $new_media->name = $request->name;
                $new_media->type = $request->fileType;
                $new_media->created_by = Auth::id();

                $new_media->save();

                foreach ($files as $file) {
                    $file_id = $this->fileService->save_media($new_media->id, $file['base64'], $new_media->type, $file["name"]);
                    $this->saveScheduleSlotFiles($new_media->id, $new_schedule->id, $file_id);
                }
                $scheduler = ScheduleSlots::where('id', $new_schedule->id)->first();
                $scheduler->media_id = $new_media->id;
                $scheduler->update();


                // if ($request->timeSlots) {
                //     $this->addTimeSlots($request, $new_schedule);
                // }
            }

            if ($request->scheduler_days) {
                $this->addTimeSlots($request, $new_schedule);
            }

            if($new_schedule) {
                $this->addOrderSummary($new_schedule->id, $request->orderSummary);
                // $this->payment($request, $new_schedule->id);
            }
            DB::commit();

        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Error creating ScheduleSlots',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    // public function saveScheduleSlotFiles($media_id, $schedule_id){
    //     $file = File::where('media_id', $media_id)->first();

    //     $schedule_slot_files = new ScheduleSlotFiles();
    //     $schedule_slot_files->file_id = $file->id;
    //     $schedule_slot_files->schedule_slot_id = $schedule_id;

    //     $schedule_slot_files->save();
    // }

    public function saveScheduleSlotFiles($media_id, $schedule_id, $file_id){
        $file = File::where('media_id', $media_id)->first();

        $schedule_slot_files = new ScheduleSlotFiles();
        $schedule_slot_files->file_id = $file_id;
        $schedule_slot_files->schedule_slot_id = $schedule_id;

        $schedule_slot_files->save();
    }

    // public function updatePlaylistFiles($tv_screen_ids, $id) {

    //     $selected_tv_ids = explode(',', $tv_screen_ids);
    //     $file = File::where('media_id', $id)->first();

    //     $tvs = TvScreen::whereIn('id', $selected_tv_ids)->get();

    //     foreach ($tvs as $tv) {
    //         if($tv->playlist_id) {
    //             PlaylistFile::create([
    //                 'playlist_id' => $tv->playlist_id,
    //                 'file_id' => $file->id,
    //             ]);

    //         }
    //     }
    // }

    private function addTimeSlots($request, $new_schedule)
    {
        $array_scheduler_days = json_decode($request->scheduler_days, true);
        $array_exclusive_slots = json_decode($request->exclusive_slots, true);


        // $array_scheduler_days = explode(',', $request->scheduler_days);
        // $array = explode(',', $request->timeSlots);
        $format = 'Y-m-d';


       foreach ($array_scheduler_days as $tv_id => $dateSchedules) {
            foreach ($dateSchedules as $originalDateString => $timeSlotStrings) {
                $dateObject = DateTime::createFromFormat('Y/m/d', $originalDateString);
                if ($dateObject) {
                    foreach ($timeSlotStrings as $timeSlotString) {
                        $exclusive_time_slot = $array_exclusive_slots[$tv_id][$originalDateString][$timeSlotString] ?? false;
                        $times = preg_split('/\s*–\s*/u', $timeSlotString);
                        if (count($times) === 2) {
                            $startTime = trim($times[0]);
                            $endTime = trim($times[1]);

                            $timeSlot = new ScheduleSlotsTime();
                            $timeSlot->schedule_id = $new_schedule->id;
                            $timeSlot->date = $dateObject->format($format);
                            $timeSlot->tv_screen_id = $tv_id;
                            $timeSlot->start_time = $startTime;
                            $timeSlot->end_time = $endTime;
                            $timeSlot->is_exclusive = $exclusive_time_slot;

                            $timeSlot->save();
                        }
                    }
                }
            }
        }

        return response()->json([
            'message' => 'ScheduleSlots created successfully',
            'schedule_slots' => $new_schedule
        ], 201);
    }

    private function addOrderSummary($schedule_id, $orderSummary){

        $orderSummaryDecoded = json_decode($orderSummary, true);

        $data = [
            'subtotal' => $orderSummaryDecoded['subtotal'],
            'amount_payable' => $orderSummaryDecoded['amount_payable'],
            'payment_method' => $orderSummaryDecoded['payment_method'],
            'tax' => $orderSummaryDecoded['tax'],
            'scheduled_slot_id' => $schedule_id,
        ];

        $this->orderSummaryService->create($data);

        $this->paymentIntent($data['amount_payable'], $data['payment_method'], $schedule_id);

    }

       //stripe payment
    private function paymentIntent($amount, $payment_method, $schedule_id) //sellerId
    {

        $user = User::find(Auth::id());
        // $seller = User::find($sellerId);

        $stripeAmount = (double) $amount * 100;
        // $applicationFee = intval($stripeAmount * 0.10);
        $finalAmount = $stripeAmount; //- $applicationFee;

        $data = [
            'amount' => $finalAmount,
            'currency' => 'usd', //$request->currency,
            'customer' => $user->stripe_customer_id, 
            'receipt_email' => $user->email, 
            'return_url' => config('app.url').'/digital-signage/scheduled-slot',
            'confirm' => true,
            'metadata' => [
                'user_id' => $user->id, 
                'schedule_slot_id' => $schedule_id,
            ],
            // 'transfer_data' => [
            //     'destination' => $seller->stripe_connect_id,
            //     'amount' => $finalAmount,
            // ],
            // 'automatic_payment_methods' => ['enabled' => true], //??
            'payment_method' => $payment_method,
            // 'application_fee_amount' => $applicationFee,
        ];


        return $this->stripePaymentService->createPaymentIntent($data);

    }

    //payment records
    // private function payment($request, $schedule_id)
    // {
    // $arr = explode(',', $request->tvscreenlist);
    // $array_scheduler_days = json_decode($request->scheduler_days, true);

    // foreach ($array_scheduler_days as $tvscreenId => $dates) {
    //     $tvscreen = TvScreen::with('playlist')->find($tvscreenId);

    //     if (!$tvscreen) {
    //         // Handle the case where the TV screen doesn't exist
    //         continue; // Or throw an exception, log, etc.
    //     }

    //     $tvscreenTotalPrice = (int)$tvscreen->price;

    //     foreach ($array_scheduler_days as $tvscreenId => $dates) {
    //     $tvscreen = TvScreen::with('playlist')->find($tvscreenId);

    //     if (!$tvscreen) {
    //         // Handle the case where the TV screen doesn't exist
    //         continue; // Or throw an exception, log, etc.
    //     }

    //     $tvscreenTotalPrice = (int)$tvscreen->price;

    //     foreach ($dates as $date => $timeSlots) {
    //         foreach ($timeSlots as $timeSlot) {
    //             // Calculate the duration of the time slot in hours
    //             list($startTime, $endTime) = explode(' – ', $timeSlot);
    //             $start = new DateTime($startTime);
    //             $end = new DateTime($endTime);
    //             $interval = $start->diff($end);
    //             $slotHours = $interval->h + ($interval->i / 60); // Total hours including minutes

    //             $amount = $slotHours * 8; 



    //             $paymentIntent = $this->paymentIntent($amount, $request->payment_method, $schedule_id, $tvscreen->created_by);

    //             if ($paymentIntent->getStatusCode() === 200) {
    //                 $paymentData = [
    //                     'customer_id' => Auth::id(), // buyer user id
    //                     'seller_id' => $tvscreen->created_by, // seller user id (get from tv screen created by)
    //                     'scheduled_slot_id' => $schedule_id,
    //                     'amount' => $amount,
    //                     'currency' => 'usd', //$request->currency,
    //                     'payment_intent_id' => $paymentIntent->original->id,
    //                     'payment_method' => $request->payment_method, // Store the payment method used
    //                     'status' => 'pending',
    //                 ];
    //                 $userPayment = $this->paymentService->store($paymentData);
    //                 $this->updateUserBalance($userPayment);
    //             } else {
    //                 DB::rollBack();
    //                 throw new InvalidArgumentException("Unsuccessful Payment.", 400);
    //             }
    //         }
    //     }
    // }
    // }
    // }

    //update seller balance
    private function updateUserBalance($userPayment)
    {

        $amount =  $userPayment->amount;
        $userId =  $userPayment->seller_id;

        $this->userBalanceService->updateOrCreate($amount, $userId);
    }

}
