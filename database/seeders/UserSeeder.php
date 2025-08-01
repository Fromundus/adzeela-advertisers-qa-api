<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserLiteDetail;
use App\Models\UserSubscription;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $default_users = [
            [
                'name' => 'Admin',
                'username' => 'admin',
                'email' => 'admin@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => 1,
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,
                'invite_code' => Str::uuid()

            ],
            [
                'name' => 'Admin Promoter',
                'username' => 'admin2',
                'email' => 'admin2@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => 2,
                'subscription' => [1],
                'stripe_customer_id' => 'cus_ReIWKab3f5oAll',
                'subscription_plan_id' => $this->getSubscriptionPlan("Basic Plan"),
                'invite_code' => Str::uuid()

            ],
            [
                'name' => 'Admin Online Marketing',
                'username' => 'admin3',
                'email' => 'admin3@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => null,
                'subscription' => [2],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Admin Workplace',
                'username' => 'admin4',
                'email' => 'admin4@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => null,
                'subscription' => [3],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Admin Queueing System',
                'username' => 'admin5',
                'email' => 'admin5@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => null,
                'subscription' => [4],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Admin Digital & Online Marketing',
                'username' => 'admin6',
                'email' => 'admin6@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => null,
                'subscription' => [1,2],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,

            ],
            [
                'name' => 'Admin Workplace & Queueing System',
                'username' => 'admin7',
                'email' => 'admin7@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => null,
                'subscription' => [3,4],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Admin Advertiser',
                'username' => 'admin8',
                'email' => 'admin8@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => 3,
                'subscription' => [1],
                'stripe_customer_id' => 'cus_S2J6iJJQBEdMiT',
                'subscription_plan_id' => null,
                'invite_code' => Str::uuid()

            ],
            [
                'name' => 'User',
                'username' => 'user',
                'email' => 'user@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'User',
                'user_type_id' => null,
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Promoter Account',
                'username' => 'user2',
                'email' => 'digitalsignage@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'User',
                'user_type_id' => 2,
                'subscription' => [1],
                'stripe_customer_id' => null,
                'subscription_plan_id' => $this->getSubscriptionPlan("Basic Plan")
            ],
            [
                'name' => 'Online Marketing Account',
                'username' => 'user3',
                'email' => 'onlinemarketing@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'User',
                'user_type_id' => null,
                'subscription' => [2],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Workplace Account',
                'username' => 'user4',
                'email' => 'workplace@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'User',
                'user_type_id' => null,
                'subscription' => [3],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Queueing System Account',
                'username' => 'user5',
                'email' => 'queueingsystem@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'User',
                'user_type_id' => null,
                'subscription' => [4],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Digital & Online Marketing Account',
                'username' => 'user6',
                'email' => 'user6@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'User',
                'user_type_id' => null,
                'subscription' => [1,2],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Workplace & Queueing Account',
                'username' => 'user7',
                'email' => 'user7@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'User',
                'user_type_id' => null,
                'subscription' => [3,4],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Advertiser Account',
                'username' => 'user8',
                'email' => 'user8@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'User',
                'user_type_id' => 3,
                'subscription' => [1],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,


            ],
            [
                'name' => 'Admin Promoter (Free)',
                'username' => 'free1',
                'email' => 'free1@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => 2,
                'subscription' => [1],
                'stripe_customer_id' => 'cus_Ru4Vepz457kDhI',
                'subscription_plan_id' => $this->getSubscriptionPlan("Free Plan"),
                'invite_code' => Str::uuid()

            ],
            [
                'name' => 'Admin Promoter (Basic)',
                'username' => 'basic1',
                'email' => 'basic1@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => 2,
                'subscription' => [1],
                'stripe_customer_id' => 'cus_Ru4UV02JBJkW8W',
                'subscription_plan_id' => $this->getSubscriptionPlan("Basic Plan"),
                'invite_code' => Str::uuid()

            ],
            [
                'name' => 'Admin Promoter (Standard)',
                'username' => 'standard1',
                'email' => 'standard1@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => 2,
                'subscription' => [1],
                'stripe_customer_id' => 'cus_Ru4USk42icIIus',
                'subscription_plan_id' => $this->getSubscriptionPlan("Standard Plan"),
                'invite_code' => Str::uuid()


            ],

            [
                'name' => 'Admin Promoter (Premium)',
                'username' => 'premium1',
                'email' => 'premium1@adzeela.test',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => 2,
                'subscription' => [1],
                'stripe_customer_id' => 'cus_Ru4Thh7SIRxdDW',
                'subscription_plan_id' => $this->getSubscriptionPlan("Premium Plan"),
                'invite_code' => Str::uuid()


            ],
            [
                'name' => 'Admin Lite',
                'username' => 'adminlite',
                'email' => 'adminlite@adzeela.test',
                'phone' => '09123456789',
                'password' => Hash::make('password@123'),
                'role' => 'Admin',
                'user_type_id' => 4,
                'subscription' => [1],
                'stripe_customer_id' => null,
                'subscription_plan_id' => null,
                'invite_code' => Str::uuid()
            ],
        ];

        // insert users
        foreach($default_users as $user){
            $new_user = User::updateOrCreate(['username' => $user['username']],[
                'name' => $user['name'],
                'username' => $user['username'],
                'email' => $user['email'],
                'password' => $user['password'],
                'user_type_id' => $user['user_type_id'],
                'stripe_customer_id' => $user['stripe_customer_id'],  
                'subscription_plan_id' => $user['subscription_plan_id'],  
                'invite_code' => isset($user['invite_code']) ? $user['invite_code'] : null
            ]);

            // assign role
            $new_user->assignRole($user['role']);
            
            // if($user['role'] == 'User'){
                if(isset($user['subscription'])){
                    foreach($user['subscription'] as $subscription){
                        UserSubscription::create([
                            'user_id' => $new_user->id,
                            'subscription_id' => $subscription
                        ]);

                    }
                }
            // }

            if($new_user->user_type_id === 4){
                UserLiteDetail::updateOrCreate([
                    'user_id' => $new_user->id,
                    'vehicle_type' => "Motorcycle",
                    'plate_number' => "1234",
                    'license' => null,
                    'selfie_with_license' => null,
                ]);
            }
        }
    }

    private function getSubscriptionPlan($name) {
        $plan = SubscriptionPlan::where("name", $name)->first();

        return $plan->id;
    }
}
