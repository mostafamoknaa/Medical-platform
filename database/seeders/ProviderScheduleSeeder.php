<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Provider;
use App\Models\ProviderSchedule;
use App\Models\Department;
use App\Models\Specialty;
use Illuminate\Support\Facades\Hash;

class ProviderScheduleSeeder extends Seeder
{
    public function run()
    {
        // Clean up old test data first
        $testPhones = ['01012345678', '01023456789', '01034567890', '01045678901', '01056789012'];
        User::whereIn('phone', $testPhones)->delete();

        // Ensure we have departments and specialties
        $department = Department::first();
        if (!$department) {
            $department = Department::create([
                'name' => 'General Medicine',
                'name_ar' => 'الطب العام',
                'name_en' => 'General Medicine'
            ]);
        }

        $specialty = Specialty::first();
        if (!$specialty) {
            $specialty = Specialty::create([
                'name' => 'Family Medicine',
                'name_ar' => 'طب الأسرة',
                'name_en' => 'Family Medicine',
                'department_id' => $department->id
            ]);
        }

        // Create 5 providers with users and schedules
        $providers = [
            ['name' => 'Dr. Ahmed Hassan', 'phone' => '01012345678'],
            ['name' => 'Dr. Sara Mohamed', 'phone' => '01023456789'],
            ['name' => 'Dr. Khaled Ali', 'phone' => '01034567890'],
            ['name' => 'Dr. Fatma Ibrahim', 'phone' => '01045678901'],
            ['name' => 'Dr. Omar Youssef', 'phone' => '01056789012'],
        ];

        $scheduleTemplates = [
            [
                ['day' => 'sunday', 'start_time' => '09:00', 'end_time' => '17:00'],
                ['day' => 'monday', 'start_time' => '09:00', 'end_time' => '17:00'],
                ['day' => 'tuesday', 'start_time' => '09:00', 'end_time' => '17:00'],
            ],
            [
                ['day' => 'monday', 'start_time' => '10:00', 'end_time' => '18:00'],
                ['day' => 'wednesday', 'start_time' => '10:00', 'end_time' => '18:00'],
                ['day' => 'thursday', 'start_time' => '10:00', 'end_time' => '18:00'],
            ],
            [
                ['day' => 'sunday', 'start_time' => '08:00', 'end_time' => '14:00'],
                ['day' => 'tuesday', 'start_time' => '08:00', 'end_time' => '14:00'],
                ['day' => 'thursday', 'start_time' => '08:00', 'end_time' => '14:00'],
            ],
            [
                ['day' => 'monday', 'start_time' => '12:00', 'end_time' => '20:00'],
                ['day' => 'wednesday', 'start_time' => '12:00', 'end_time' => '20:00'],
                ['day' => 'friday', 'start_time' => '12:00', 'end_time' => '20:00'],
            ],
            [
                ['day' => 'sunday', 'start_time' => '14:00', 'end_time' => '22:00'],
                ['day' => 'tuesday', 'start_time' => '14:00', 'end_time' => '22:00'],
                ['day' => 'thursday', 'start_time' => '14:00', 'end_time' => '22:00'],
            ],
        ];

        foreach ($providers as $index => $providerData) {
            // Create user
            $user = User::create([
                'name' => $providerData['name'],
                'phone' => $providerData['phone'],
                'password' => Hash::make('password123'),
                'role' => 'provider',
            ]);

            // Create provider
            $provider = Provider::create([
                'user_id' => $user->id,
                'provider_type' => 'doctor',
                'department_id' => $department->id,
                'specialty_id' => $specialty->id,
                'verification_status' => 'approved',
                'license_number' => 'LIC-' . str_pad($index + 1, 5, '0', STR_PAD_LEFT),
            ]);

            // Create schedules for this provider
            foreach ($scheduleTemplates[$index] as $schedule) {
                ProviderSchedule::create([
                    'provider_id' => $provider->id,
                    'day' => $schedule['day'],
                    'start_time' => $schedule['start_time'],
                    'end_time' => $schedule['end_time']
                ]);
            }

            $this->command->info("Created provider: {$providerData['name']} with " . count($scheduleTemplates[$index]) . " schedules");
        }

        $this->command->info('✅ Successfully created 5 providers with users and schedules!');
    }
}
