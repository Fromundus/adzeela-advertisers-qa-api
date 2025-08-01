<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubscriptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subscriptions = [
            ['name' => 'Digital Signage'],
            ['name' => 'Online Marketing'],
            ['name' => 'Work Place'],
            ['name' => 'Queueing System'],
        ];

        foreach ($subscriptions as $subscription) {
            \App\Models\Subscription::create($subscription);
        }
    }
}
