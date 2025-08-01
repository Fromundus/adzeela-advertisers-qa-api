<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SubscriptionSeeder::class,
            UserTypeSeeder::class,
            UserSeeder::class,
            // MediaSeeder::class,
            // FileSeeder::class,
            // TvScreenSeeder::class,
            // PlaylistSeeder::class,
            // PlaylistFileSeeder::class
        ]);
    }
}
