<?php

namespace App\Console\Commands;

use App\Events\HourlyApiCallEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class HourlyApiCall extends Command
{
    protected $signature = 'api:call';
    protected $description = 'Call an API every hour and broadcast a notification';

    public function handle()
    {
        // Simulate an API call
        $response = Http::get(config('app.url').'/api/get_scheduled_slots_current_time');

        if ($response->successful()) {
            // Extract value from the API response
            $data = $response->json(); // Decode JSON response into an array
            $schedule_slots = $data["schedule_slots"];


            if (count($schedule_slots) > 0) { // Replace 'key' with the actual key in your API response
                // $value = $data['currentTime']; // Extract the specific value

                // Create the message using the extracted value
                // $message = "API call successful: {$value} at " ;

                // $data = [
                //     // "message" => $message,
                //     "currentTime" => $this->roundTimeToNearestThreeHours($data['currentTime']),
                // ];

                // Broadcast the event with the message
                broadcast(new HourlyApiCallEvent($data));
                // $this->info($message);
            } else {
                broadcast(new HourlyApiCallEvent($data));
                $this->error("Key not found in API response.");
            }
        } else {
            $this->error("API call failed.");
        }
    }

    // function roundTimeToNearestThreeHours($currentTime) {
    //     $parts = explode(':', $currentTime);
    //     $hour = (int) $parts[0];
    
    //     if ($hour >= 21 && $hour < 24) {
    //         return '21:00';
    //     } 
    //     elseif ($hour >= 0 && $hour < 3) {
    //         return '00:00';
    //     } elseif ($hour >= 3 && $hour < 6) {
    //         return '03:00';
    //     } elseif ($hour >= 6 && $hour < 9) {
    //         return '06:00';
    //     } elseif ($hour >= 9 && $hour < 12) {
    //         return '09:00';
    //     } elseif ($hour >= 12 && $hour < 15) {
    //         return '12:00';
    //     } elseif ($hour >= 15 && $hour < 18) {
    //         return '15:00';
    //     } elseif ($hour >= 18 && $hour < 21) {
    //         return '18:00';
    //     } else {
    //         return $currentTime;
    //     }
    // }
}
