<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TimezonesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $file = base_path('database/seed_files/timezones.txt');

        $handle = fopen($file, 'r');
        $batch = [];

        while (($line = fgets($handle)) !== false) {
            $columns = explode("\t", $line);

            $name = $columns[1];
            $countryCode = $columns[8];
            $admin1Code = $columns[10];
            $timezone = $columns[17];

            if (!empty($timezone)) {
                $batch[] = [
                    'name' => $name,
                    'country_code' => $countryCode,
                    'admin1_code' => $admin1Code,
                    'timezone' => $timezone,
                 
                ];
            }

            if (count($batch) === 1000) {
                DB::table('timezones')->insert($batch);
                $batch = [];
            }
        }

        // Insert any remaining rows
        if (!empty($batch)) {
            DB::table('timezones')->insert($batch);
        }

        fclose($handle);
        echo "✅ timezones seeded!\n";
    }
}
