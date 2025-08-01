<?php

namespace App\Services;

class SubscriptionPlanService
{
    public static function getPromoterPlanDetails(string $planName)
    {
        // maybe better to have it in the database
       
        $plans = [
            'free' => [
                'max_tv_screens' => 'Register 1 TV screen',
                'advertising' => 'Public advertising only (Private advertising is restricted)',
                'playlist_creation' => 'Can create 1 playlist',
                'content_scheduling' => 'Basic content scheduling',
                'additional_users' => 'Cannot add additional users',
                'analytics_insights' => 'No access to analytics & insights',
                'support_details' => 'No priority support',
            ],
            'basic' => [
                'max_tv_screens' => 'Register up to 5 TV screens',
                'advertising' => 'Public advertising only (Private advertising is restricted)',
                'playlist_creation' => 'Can create 5 playlists',
                'content_scheduling' => 'Basic content scheduling',
                'additional_users' => 'Add 2 additional user',
                'analytics_insights' => 'Basic analytics & insights',
                'support_details' => 'Email support',
            ],
            'standard' => [
                'max_tv_screens' => 'Register up to 10 TV screens',
                'advertising' => 'Public & Private advertising enabled',
                'playlist_creation' => 'Can create 10 playlists',
                'content_scheduling' => 'Advanced content scheduling',
                'additional_users' => 'Add up to 4 additional users',
                'analytics_insights' => 'Advanced analytics & insights',
                'support_details' => 'Priority email & chat support',
            ],
            'premium' => [
                'max_tv_screens' => 'Unlimited TV screen registrations',
                'advertising' => 'Public & Private advertising enabled',
                'playlist_creation' => 'Unlimited playlist creation',
                'content_scheduling' => 'Advanced content scheduling & campaign management',
                'additional_users' => 'Add up to 4 additional users',
                'analytics_insights' => 'Detailed analytics & custom reporting',
                'support_details' => 'Priority IT support (24/7 email, chat, and phone support)',
            ],
        ];
        
        

        return $plans[$planName] ?? null;
    }

    public static function getAdvertiserPlanDetails(string $planName)
    {
  
        $plans = [
            'free' => [
                // 'advertising_cost' => 'Advertise for FREE'
                'ads_limit' => 'Advertise for FREE',
                'advertising_areas' => '3-day free advertising (limited to 1 ZIP code))',
                'scheduling_options' => 'Limited time slot: Ads can run between 8 PM - 10 PM only',
                'playlist_creation' => 'Unlimited playlist creation',
                'analytics_reporting' => 'No access to premium ad scheduling',
                'priority_support' => 'No advanced analytics or reporting',
            ],
            'basic' => [
                // 'advertising_cost' => '[Price]',
                'ads_limit' => 'Create up to 15 ads',
                'advertising_areas' => 'Advertise in up to 5 areas (ZIP codes)',
                'scheduling_options' => 'Flexible scheduling options (select preferred time slots)',
                'playlist_creation' => 'Unlimited playlist creation',
                'analytics_reporting' => 'Basic analytics & insights',
                'priority_support' => 'No priority support',
            ],
            'standard' => [
                // 'advertising_cost' => '[Price]',
                'ads_limit' => 'Create up to 25 ads',
                'advertising_areas' => 'Advertise in up to 10 areas (ZIP codes)',
                'scheduling_options' => 'Advanced scheduling & campaign management',
                'playlist_creation' => 'Unlimited playlist creation',
                'analytics_reporting' => 'Ad performance tracking & insights',
                'priority_support' => 'Email & chat support',
            ],
            'premium' => [
                // 'advertising_cost' => '[Price]',
                'ads_limit' => 'Create up to 50 ads',
                'advertising_areas' => 'Advertise in up to 15 areas (ZIP codes)',
                'scheduling_options' => 'Full scheduling control',
                'playlist_creation' => 'Unlimited playlist creation',
                'analytics_reporting' => 'Detailed performance analytics & custom reporting',
                'campaign_management' => 'Multi-location campaign management',
                'priority_support' => 'Priority IT support (24/7 email, chat, and phone support)',
            ],
        ];
        
        return $plans[$planName] ?? null;
    }


    // use to validate user plan limits in backend methods
    public function validatePlanLimits(string $planName, string $access, string $userType)
    {
        if($userType == 'advertiser') {
            $accessLimits = self::getAdvertiserPlanDetails($planName);
        } else if ($userType == 'promoter') {
            $accessLimits = self::getPromoterPlanDetails($planName);
        } else {
            throw new \Exception('Undefined User Type');
        }
 
        if (!$accessLimits) {
            throw new \Exception('Invalid plan');
        }

        return $accessLimits[$access];
    }

    // use to retrive user's plan upon login
    public function retrievePlanLimits(string $planName, string $userType)
    {
        if($userType == 'advertiser') {
            $accessLimits = self::getAdvertiserPlanDetails($planName);
        } else if ($userType == 'promoter') {
            $accessLimits = self::getPromoterPlanDetails($planName);
        } else {
            throw new \Exception('Undefined User Type');
        }

        if (!$accessLimits) {
            throw new \Exception('Invalid plan');
        }

        return $accessLimits;
    }
}
