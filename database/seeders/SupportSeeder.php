<?php

namespace Database\Seeders;

use App\Models\Support;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SupportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $support = Support::create([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(), // ✅ Mark as verified
        ]);
        
        // Assign the role to the user
        $support->assignRole('SuperAdmin');

        $support = Support::create([
            'name' => 'Support Admin',
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(), // ✅ Mark as verified
        ]);
        
        // Assign the role to the user
        $support->assignRole('Admin');
    }
}
