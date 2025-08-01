<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User; // Import the User model

class LinkSeeder extends Seeder
{
    public function run(): void
    {
        $user_ids = User::pluck('id')->toArray();

        $links = [
            [
                'created_by' => $user_ids ? $user_ids[array_rand($user_ids)] : null, // Assign a random user or null
                'file_name' => 'sample_file1.pdf',
                'video_type' => 'link', 
                'url' => 'https://example.com/file1.pdf',
                'name' => 'Document 1',
            ],
            [
                'created_by' => $user_ids ? $user_ids[array_rand($user_ids)] : null,
                'file_name' => 'video2.mp4',
                'video_type' => 'mp4',
                'url' => 'https://example.com/video2.mp4',
                'name' => 'Video 2',
            ],
            [
                'created_by' => $user_ids ? $user_ids[array_rand($user_ids)] : null,
                'file_name' => 'link',
                'video_type' => 'youtube',
                'url' => 'https://youtube.com/watch?v=some_video_id',
                'name' => 'YouTube Video',
            ],
        ];

        DB::table('links')->insert($links);


   
    }
}