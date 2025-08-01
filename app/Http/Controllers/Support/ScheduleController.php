<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\ScheduleSlotTimeResource;
use App\Http\Resources\TvScreenResource;
use App\Mail\ScheduleSlotApproveEmail;
use App\Mail\ScheduleSlotDisapproveEmail;
use App\Models\OrderSummary;
use App\Models\ScheduleSlots;
use App\Models\ScheduleSlotsTime;
use App\Models\TvScreen;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\UserBalanceService;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ScheduleController extends Controller
{

    protected $paymentService;
    protected $userBalanceService;

    public function __construct(PaymentService $paymentService, UserBalanceService $userBalanceService)
    {
        $this->paymentService = $paymentService;
        $this->userBalanceService = $userBalanceService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(PaginationRequest $request)
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'name');
        $search = $request->input('search', null);
        $sortBy = $request->input('sortBy', 'date');
        $sortDir = $request->input('sortDir', 'desc');
        $now = Carbon::now();
        
        try {
            $data = ScheduleSlotsTime::with(['tvScreen', 'slot.files.file', 'slot.user'])
                ->when($sortBy, function ($query) use ($sortBy, $sortDir) {
                    return $query->orderBy($sortBy, $sortDir);
                })
                ->when($filter === 'name' && $search, function ($query) use ($search) {
                    return $query->whereHas('slot', function ($q) use ($search) {
                        $q->where('slot_name', 'like', '%' . $search . '%');
                    });
                })
                ->when($filter === 'address' && $search, function ($query) use ($search) {
                    return $query->whereHas('tvScreen', function ($q) use ($search) {
                        $q->whereRaw("MATCH(address, city, state, country) AGAINST(? IN NATURAL LANGUAGE MODE)", [$search]);
                    });
                })
                ->where('date', '>=', $now->copy()->format('Y-m-d'))
                ->paginate($perPage, ['*'], 'page', $page);
    
            return ScheduleSlotTimeResource::collection($data);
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

    public function approval(Request $request, string $id)
    {
        try {
            $request->validate([
                'status' => 'required|string|in:-1,0,1',
            ]);

            $status = $request->input('status', -1);

            $schedule = ScheduleSlotsTime::with('slot.user')->find($id);

            if (!$schedule) {
                return response()->json([
                    'message' => 'Schedule not found',
                ], 404);
            }

            $createdBy = $schedule?->slot?->user;
            $name = $createdBy ? $createdBy->name : '';
            $email = $createdBy ? $createdBy->email : '';

            DB::beginTransaction();

            $schedule->update([
                'status' => $status,
            ]);


            if($status === "1"){
                $this->payment($schedule->tv_screen_id, $schedule->schedule_id, $schedule->is_exclusive);
            }

            DB::commit();


            // if ($schedule->status == -1) {
            //     Mail::to($email)->send(new ScheduleSlotDisapproveEmail($name, $schedule->name));
            // } elseif ($schedule->status == 1) {
            //     Mail::to($email)->send(new ScheduleSlotApproveEmail($name, $schedule->name));
            // }

            return response()->json([
                'message' => 'Schedule status updated successfully',
                'data' => new ScheduleSlotTimeResource($schedule)
            ]);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Error updated schedule status',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    private function payment($tv_id, $schedule_id, $is_exclusive)
    {
     $tvscreen = TvScreen::with('playlist')->find($tv_id);
     $order_summary = OrderSummary::where('scheduled_slot_id', $schedule_id)->first();
     $schedule_slot = ScheduleSlots::where('id', $schedule_id)->first();
     $discount = 8; //40 * 0.20;
     $slot_price = $is_exclusive ? 40 - $discount : 8;

     $paymentData = [
                        'customer_id' => $schedule_slot->created_by, //buyer
                        'seller_id' => $tvscreen->created_by, 
                        'scheduled_slot_id' => $schedule_id,
                        'amount' => $slot_price + ($tvscreen->price * 3),
                        'currency' => 'usd', 
                        'payment_intent_id' => null,
                        'payment_method' => $order_summary->payment_method, 
                        'status' => 'sent',
                    ];
        $userPayment = $this->paymentService->store($paymentData);
        $this->updateUserBalance($userPayment);
    }

    private function updateUserBalance($userPayment)
    {

        $amount =  $userPayment->amount;
        $userId =  $userPayment->seller_id;

        $this->userBalanceService->updateOrCreate($amount, $userId);
    }
}
