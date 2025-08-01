<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use League\Csv\Reader; 

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         // 1. Countries (from a CSV file)
         $countryCsvFile = base_path('database/seed_files/countries.csv'); 
         $countryCsv = Reader::createFromPath($countryCsvFile, 'r');
         $countryCsv->setHeaderOffset(0); 
 
         foreach ($countryCsv as $record) {
             DB::table('countries')->insert([
                 'iso_code' => $record['iso2'],
                 'name' => $record['name'],
                 'region' => $record['region'] ?? null,
                 'latitude' => ((float)$record['latitude']) ?? null,
                 'longitude' => ((float)$record['longitude']) ?? null,
             ]);
         }

        // 2. States (from a CSV file)
        $stateCsvFile = base_path('database/seed_files/states.csv');
        $stateCsv = Reader::createFromPath($stateCsvFile, 'r');
        $stateCsv->setHeaderOffset(0);

        foreach ($stateCsv as $record) {
             $country = DB::table('countries')->where('iso_code', $record['country_code'])->first();
             if ($country) { 
                DB::table('states')->insert([
                    'name' => $record['name'],
                    'country_id' => $country->id,
                    'latitude' => ((float)$record['latitude']) ?? null,
                    'longitude' => ((float)$record['longitude']) ?? null,
                ]);
             } else {
                $this->command->warn("Country with code {$record['country_code']} not found for state {$record['name']}.");
             }
        }

        // 3. Cities (from a CSV file)
        $cityCsvFile = base_path('database/seed_files/cities.csv');
        $cityCsv = Reader::createFromPath($cityCsvFile, 'r');
        $cityCsv->setHeaderOffset(0);

        foreach ($cityCsv as $record) {
           $state = DB::table('states')->where('name', $record['state_name'])->first();
            $country = DB::table('countries')->where('iso_code', $record['country_code'])->first();

            if ($state && $country) { 
                DB::table('cities')->insert([
                    'name' => $record['name'],
                    'state_id' => $state->id,
                    'country_id' => $country->id,
                    'latitude' => ((float)$record['latitude']) ?? null,
                    'longitude' => ((float)$record['longitude']) ?? null,
                ]);
            } else {
                $this->command->warn("State {$record['state_name']} or Country {$record['country_code']} not found for city {$record['name']}.");
            }
        }
         
    }
}
