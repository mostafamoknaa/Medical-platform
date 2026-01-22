<?php

namespace database\seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MedicalPlatformSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin User',
            'phone' => '01000000000',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Departments & Specialties
        $dentistry = Department::create(['name' => 'Dentistry']);
        $spec = $dentistry->specialties()->create(['name' => 'General Dentist']);
        $spec->services()->createMany([
            ['name' => 'Teeth Cleaning', 'base_price' => 200],
            ['name' => 'Extraction', 'base_price' => 500],
        ]);

        $cardiology = Department::create(['name' => 'Cardiology']);
        $cardioSpec = $cardiology->specialties()->create(['name' => 'Cardiologist']);
        $cardioSpec->services()->createMany([
            ['name' => 'ECG', 'base_price' => 300],
            ['name' => 'Consultation', 'base_price' => 600],
        ]);
    }
}
