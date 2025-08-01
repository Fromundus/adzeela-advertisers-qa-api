<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SubscriptionPaymentReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'api:subscription-payment-reminder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Http::post(config('app.url') . '/api/subscription-payment-reminder');

        // Simulate an API call
        // $response = Http::post(config('app.url') . '/api/subscription-payment-reminder');

        // if ($response->successful()) {
        //     // Extract value from the API response
        //     $data = $response->json(); // Decode JSON response into an array

        //     if (isset($data['message'])) { // Replace 'key' with the actual key in your API response
        //         $value = $data['currentTime']; // Extract the specific value

        //         // Create the message using the extracted value
        //         $message = "API call successful: {$value} at ";

        //         // Broadcast the event with the message
        //         broadcast(new SubscriptionPaymentReminder($message));
        //         $this->info($message);
        //     } else {
        //         $this->error("Key not found in API response.");
        //     }
        // } else {
        //     $this->error("API call failed.");
        // }
    }
}
