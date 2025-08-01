<?php

namespace Database\Seeders;

use App\Models\ScheduleSlots;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ScheduleSlotsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
      ScheduleSlots::factory(14)->create();

    }
}
