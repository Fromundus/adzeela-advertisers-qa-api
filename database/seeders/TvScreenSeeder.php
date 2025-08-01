<?php

namespace Database\Seeders;

use App\Models\TvScreen;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TvScreenSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // TvScreen::factory(5)->create();

        DB::table('tv_screens')->insert([
            [
                'name' => 'Screen 1',
                'playlist_id' => 1,
                'address' => '123 Main St',
                'zip_code' => '12345',
                'setup' => 'Wall Mount',
                'size' => '55 inches',
                // 'playlist_name' => 'Playlist A',
                'tv_screen_location' => 'Lobby',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Screen 2',
                'playlist_id' => 2,
                'address' => '456 Elm St',
                'zip_code' => '67890',
                'setup' => 'Floor Stand',
                'size' => '65 inches',
                // 'playlist_name' => 'Playlist B',
                'tv_screen_location' => 'Conference Room',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Screen 3',
                'playlist_id' => 1,
                'address' => '789 Oak St',
                'zip_code' => '11223',
                'setup' => 'Ceiling Mount',
                'size' => '75 inches',
                // 'playlist_name' => 'Playlist C',
                'tv_screen_location' => 'Reception',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Screen 4',
                'playlist_id' => 2,
                'address' => '101 Pine St',
                'zip_code' => '44556',
                'setup' => 'Wall Mount',
                'size' => '43 inches',
                // 'playlist_name' => 'Playlist D',
                'tv_screen_location' => 'Waiting Area',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Screen 5',
                'playlist_id' => 1,
                'address' => '202 Birch St',
                'zip_code' => '78901',
                'setup' => 'Floor Stand',
                'size' => '85 inches',
                // 'playlist_name' => 'Playlist E',
                'tv_screen_location' => 'Meeting Room',
                'created_at' => now(),
                'updated_at' => now()
            ],
        ]);
    }
}
