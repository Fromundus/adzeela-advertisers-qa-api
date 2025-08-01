<?php

namespace App\Http\Controllers\Lite;

use App\Http\Controllers\Controller;
use App\Http\Resources\FileResource;
use App\Models\File;
use App\Models\ScheduleSlotsTime;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleSlotsLiteController extends Controller
{
    public function get_scheduled_slots_current_time($owner_id)
    {
        $currentTime = Carbon::now('Asia/Manila')->format('H:i'); // Current time in Philippine Time
        $currentDate = Carbon::now('Asia/Manila')->format('Y-m-d'); // Current date in Philippine Time

        if($currentTime >= '21:00'){
            $scheduledSlots = DB::table('scheduled_slots')
                ->join('scheduled_time_slots', 'scheduled_slots.id', '=', 'scheduled_time_slots.schedule_id')
                ->where('scheduled_time_slots.start_time', '<=', $currentTime)
                ->where('scheduled_time_slots.end_time', '=', '00:00')
                ->where('scheduled_time_slots.date', '=', $currentDate)
                ->where('scheduled_time_slots.status', '=', '1')
                // ->whereRaw("FIND_IN_SET(?, scheduled_slots.schedule_days)", [$currentDate])
                ->select('scheduled_slots.*') // Select only columns from `scheduled_slots`
                ->get();
        } else {
            $scheduledSlots = DB::table('scheduled_slots')
                ->join('scheduled_time_slots', 'scheduled_slots.id', '=', 'scheduled_time_slots.schedule_id')
                ->where('scheduled_time_slots.start_time', '<=', $currentTime)
                ->where('scheduled_time_slots.end_time', '>=', $currentTime)
                ->where('scheduled_time_slots.date', '=', $currentDate)
                ->where('scheduled_time_slots.status', '=', '1')
                // ->whereRaw("FIND_IN_SET(?, scheduled_slots.schedule_days)", [$currentDate])
                ->select('scheduled_slots.*') // Select only columns from `scheduled_slots`
                ->get();
        }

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

        $scheduledSlotsWithFiles = $scheduledSlots->map(function ($slot) use ($license, $selfie_with_license, $qrcodes) {
            $slot_files = DB::table('schedule_slot_files')
            ->join('scheduled_time_slots', 'scheduled_time_slots.schedule_id', '=', 'schedule_slot_files.schedule_slot_id')
            ->where('schedule_slot_id', $slot->id)
            ->get();
            
            $fileIds = $slot_files->pluck('file_id')->toArray();

            $tvIds = $slot_files->pluck('tv_screen_id')->unique()->values()->toArray();
        
            $files = File::whereIn('id', $fileIds)->get();
        
            $slot->files = FileResource::collection($files);

            // $slotFiles = FileResource::collection($files)->toArray(request());

            // $slot->files = array_merge(
            //     $slotFiles,
            //     [$license],
            //     $selfie_with_license ? [$selfie_with_license] : [],
            //     $qrcodes
            // );

            $slot->tv_screen_id = $tvIds;
        
            return $slot;
        });

        $litedetails = array_merge(
            // $slotFiles,
            [$license],
            $selfie_with_license ? [$selfie_with_license] : [],
            $qrcodes
        );

        $userDetails = [
            "name" => $user->name,
            "plate_number" => $user->litedetails->plate_number,
            "vehicle_type" => $user->litedetails->vehicle_type,
        ];
        
        return response()->json([
            'message' => 'Testing 123',
            'url' => config('app.url'),
            'currentTime' => $currentTime,
            'status' => true,
            'schedule_slots' => $scheduledSlotsWithFiles,
            'litedetails' => $litedetails,
            'userdetails' => $userDetails,
        ], 201);

            // return response()->json([
            //     'message' => 'Testing 123',
            //     'url' => config('app.url'),
            //     'currentTime' => $currentTime,
            //     'status' => true,
            //     'schedule_slots' => $scheduledSlots
            // ], 201);

    }
}
