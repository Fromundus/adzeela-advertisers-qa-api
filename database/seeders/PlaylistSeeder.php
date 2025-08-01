<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlaylistSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('playlists')->insert([
            [
                'name' => 'Playlist 1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Playlist 2',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
