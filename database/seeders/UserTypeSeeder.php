<?php

namespace Database\Seeders;

use App\Models\UserType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class UserTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        UserType::create(['user_type' => 'System Admin']);
        UserType::create(['user_type' => 'Promoter']);
        UserType::create(['user_type' => 'Advertiser']);
        UserType::create(['user_type' => 'Lite']);
    }
}
