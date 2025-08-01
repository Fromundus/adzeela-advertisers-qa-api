<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MediaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('medias')->insert([
            ['name' => 'Test Images', 'type' => 'file', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Test Videos', 'type' => 'file', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
