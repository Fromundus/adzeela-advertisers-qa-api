<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $promoter_plans = [
            [
                'name' => 'Free Plan',
                'role' => 'promoter',
                'features' => json_encode([
                    'register_tv_screen' => 1,
                    'public_advertising' => true,
                    'private_advertising' => false,
                    'unlimited_playlist_creation' => true,
                    'basic_content_scheduling' => true,
                    'additional_users' => 0,
                    'additional_playlist' => 1,
                    'analytics_and_insights' => false,
                    'priority_support' => false
                ])
            ],
            [
                'name' => 'Basic Plan',
                'role' => 'promoter',
                'features' => json_encode([
                    'register_tv_screen' => 5,
                    'public_advertising' => true,
                    'private_advertising' => true,
                    'unlimited_playlist_creation' => true,
                    'basic_content_scheduling' => true,
                    'additional_users' => 2,
                    'additional_playlist' => 5,
                    'analytics_and_insights' => 'Basic',
                    'priority_support' => 'Email support'
                ])
            ],
            [
                'name' => 'Standard Plan',
                'role' => 'promoter',
                'features' => json_encode([
                    'register_tv_screen' => 10,
                    'public_advertising' => true,
                    'private_advertising' => true,
                    'unlimited_playlist_creation' => true,
                    'advanced_content_scheduling' => true,
                    'additional_users' => 4,
                    'additional_playlist' => 10,
                    'analytics_and_insights' => 'Advanced',
                    'priority_support' => 'Email & chat support'
                ])
            ],
            [
                'name' => 'Premium Plan',
                'role' => 'promoter',
                'features' => json_encode([
                    'register_tv_screen' => 5000,
                    'public_advertising' => true,
                    'private_advertising' => true,
                    'unlimited_playlist_creation' => true,
                    'advanced_content_scheduling' => true,
                    'additional_users' => 4,
                    'additional_playlist' => 100,
                    'analytics_and_insights' => 'Detailed',
                    'priority_support' => '24/7 email, chat, and phone support',
                    'multi_location_management' => true
                ])
            ]
        ];

        // $advertiser_plans = [
        //     [
        //         'name' => 'Free Plan',
        //         'role' => 'advertiser',
        //         'features' => json_encode([
        //             'advertise_for_free' => true,
        //             'free_advertising_days' => 3,
        //             'advertising_area' => '1 ZIP code',
        //             'time_slot' => '8 PM - 10 PM',
        //             'unlimited_playlist_creation' => true,
        //             'premium_ad_scheduling' => false,
        //             'advanced_analytics_reporting' => false
        //         ])
        //     ],
        //     [
        //         'name' => 'Basic Plan',
        //         'role' => 'advertiser',
        //         'features' => json_encode([
        //             'create_ads' => 15,
        //             'advertising_areas' => 'up to 5 ZIP codes',
        //             'scheduling_options' => 'flexible time slots',
        //             'unlimited_playlist_creation' => true,
        //             'analytics_insights' => 'basic',
        //             'priority_support' => false
        //         ])
        //     ],
        //     [
        //         'name' => 'Standard Plan',
        //         'role' => 'advertiser',
        //         'features' => json_encode([
        //             'create_ads' => 25,
        //             'advertising_areas' => 'up to 10 ZIP codes',
        //             'scheduling_campaign_management' => 'advanced',
        //             'unlimited_playlist_creation' => true,
        //             'ad_performance_tracking_insights' => true,
        //             'support' => 'email & chat'
        //         ])
        //     ],
        //     [
        //         'name' => 'Premium Plan',
        //         'role' => 'advertiser',
        //         'features' => json_encode([
        //             'create_ads' => 50,
        //             'advertising_areas' => 'up to 15 ZIP codes',
        //             'scheduling_control' => 'full',
        //             'unlimited_playlist_creation' => true,
        //             'performance_analytics_reporting' => 'detailed',
        //             'campaign_management' => 'multi-location',
        //             'priority_IT_support' => '24/7 email, chat, and phone support'
        //         ])
        //     ]
        // ];


        foreach ($promoter_plans as $promoter_plan) {
            SubscriptionPlan::updateOrCreate(['name' => $promoter_plan['name']], $promoter_plan);
        }

        // foreach ($advertiser_plans as $advertiser_plan) {
        //     SubscriptionPlan::create($advertiser_plan);
        // }
    }
}
