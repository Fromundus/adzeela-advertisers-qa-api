<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('files')->insert([
            [
                'media_id' => 1,
                'name' => 'sample-image1.png',
                'type' => 'image',
                'size' => '69.3 KB',
                'mime_type' => 'image/jpg',
                'path' => 'storage/media/images/sample-image.jpg',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'media_id' => 1,
                'name' => 'sample-image2.png',
                'type' => 'image',
                'size' => '69.3 KB',
                'mime_type' => 'image/jpg',
                'path' => 'storage/media/images/sample-image.jpg',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'media_id' => 1,
                'name' => 'sample-image3.png',
                'type' => 'image',
                'size' => '69.3 KB',
                'mime_type' => 'image/jpg',
                'path' => 'storage/media/images/sample-image.jpg',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'media_id' => 1,
                'name' => 'sample-image4.png',
                'type' => 'image',
                'size' => '69.3 KB',
                'mime_type' => 'image/jpg',
                'path' => 'storage/media/images/sample-image.jpg',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'media_id' => 1,
                'name' => 'sample-image5.png',
                'type' => 'image',
                'size' => '69.3 KB',
                'mime_type' => 'image/jpg',
                'path' => 'storage/media/images/sample-image.jpg',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'media_id' => 2,
                'name' => 'test video',
                'type' => 'video',
                'size' => '701 KB',
                'mime_type' => 'video/mp4',
                'path' => 'storage/media/videos/test-video.mp4',
                'created_at' => now(),
                'updated_at' => now()
            ],
        ]);
    }
}
