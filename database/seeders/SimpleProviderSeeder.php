<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Provider;
use App\Models\ProviderSchedule;
use App\Models\Department;
use App\Models\Specialty;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SimpleProviderSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('🌱 Creating providers with schedules...');

        // Get or create department
        $dept = Department::firstOrCreate(
            ['name_en' => 'General Medicine'],
            ['name' => 'General Medicine', 'name_ar' => 'الطب العام']
        );

        // Get or create specialty
        $spec = Specialty::firstOrCreate(
            ['name_en' => 'Family Medicine', 'department_id' => $dept->id],
            ['name' => 'Family Medicine', 'name_ar' => 'طب الأسرة']
        );

        // Provider data
        $providers = [
            ['name' => 'Dr. Ahmed Hassan', 'phone' => '01112345001'],
            ['name' => 'Dr. Sara Mohamed', 'phone' => '01112345002'],
            ['name' => 'Dr. Khaled Ali', 'phone' => '01112345003'],
            ['name' => 'Dr. Fatma Ibrahim', 'phone' => '01112345004'],
            ['name' => 'Dr. Omar Youssef', 'phone' => '01112345005'],
        ];

        foreach ($providers as $index => $providerData) {
            // Check if user already exists
            $user = User::where('phone', $providerData['phone'])->first();

            if (!$user) {
                $user = User::create([
                    'name' => $providerData['name'],
                    'phone' => $providerData['phone'],
                    'password' => Hash::make('password123'),
                    'role' => 'provider',
                ]);

                $provider = Provider::create([
                    'user_id' => $user->id,
                    'provider_type' => 'doctor',
                    'department_id' => $dept->id,
                    'specialty_id' => $spec->id,
                    'verification_status' => 'approved',
                    'license_number' => 'LIC-2026-' . str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                ]);

                // Add 3 schedules per provider
                $days = [
                    ['day' => 'sunday', 'start' => '09:00', 'end' => '17:00'],
                    ['day' => 'tuesday', 'start' => '10:00', 'end' => '18:00'],
                    ['day' => 'thursday', 'start' => '14:00', 'end' => '22:00'],
                ];

                foreach ($days as $schedule) {
                    ProviderSchedule::create([
                        'provider_id' => $provider->id,
                        'day' => $schedule['day'],
                        'start_time' => $schedule['start'],
                        'end_time' => $schedule['end']
                    ]);
                }

                $this->command->info("✅ Created: {$providerData['name']} with 3 schedules");
            } else {
                $this->command->warn("⚠️  Skipped: {$providerData['name']} (already exists)");
            }
        }

        $this->command->info('🎉 Seeding completed!');
    }
}
