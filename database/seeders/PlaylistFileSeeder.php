<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlaylistFileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $playlistIds = DB::table('playlists')->pluck('id');

        $fileIds = DB::table('files')->pluck('id');

        if ($fileIds->count() < 5) {
            $this->command->error('Not enough files available in the files table.');
            return;
        }

        $playlistFileData = [];
        foreach ($playlistIds as $playlistId) {
            $fileIdsSubset = $fileIds->random(5);

            foreach ($fileIdsSubset as $fileId) {
                $playlistFileData[] = [
                    'playlist_id' => $playlistId,
                    'file_id' => $fileId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('playlist_files')->insert($playlistFileData);
    }
}
