<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DirectSQLSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('🌱 Inserting test data via SQL...');

        try {
            // Insert Departments
            DB::table('departments')->insertOrIgnore([
                ['name' => 'Dentistry', 'name_en' => 'Dentistry', 'name_ar' => 'طب الأسنان', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Cardiology', 'name_en' => 'Cardiology', 'name_ar' => 'أمراض القلب', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Dermatology', 'name_en' => 'Dermatology', 'name_ar' => 'الأمراض الجلدية', 'created_at' => now(), 'updated_at' => now()],
            ]);
            $this->command->info('✅ Departments created');

            // Get department IDs
            $depts = DB::table('departments')->get();

            // Insert Specialties
            foreach ($depts as $dept) {
                DB::table('specialties')->insertOrIgnore([
                    'name' => 'General ' . $dept->name,
                    'name_en' => 'General ' . $dept->name_en,
                    'name_ar' => 'عام ' . $dept->name_ar,
                    'department_id' => $dept->id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
            $this->command->info('✅ Specialties created');

            // Insert Users (Providers)
            $password = Hash::make('password123');
            $providerPhones = ['01112345001', '01112345002', '01112345003', '01112345004', '01112345005'];
            $providerNames = ['Dr. Ahmed Hassan', 'Dr. Sara Mohamed', 'Dr. Khaled Ali', 'Dr. Fatma Ibrahim', 'Dr. Omar Youssef'];

            foreach ($providerNames as $index => $name) {
                DB::table('users')->insertOrIgnore([
                    'name' => $name,
                    'phone' => $providerPhones[$index],
                    'password' => $password,
                    'role' => 'provider',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
            $this->command->info('✅ Provider users created');

            // Get created users
            $users = DB::table('users')->whereIn('phone', $providerPhones)->get();
            $specs = DB::table('specialties')->get();

            // Insert Providers
            foreach ($users as $index => $user) {
                $spec = $specs[$index % $specs->count()];
                DB::table('providers')->insertOrIgnore([
                    'user_id' => $user->id,
                    'provider_type' => 'doctor',
                    'department_id' => $spec->department_id,
                    'specialty_id' => $spec->id,
                    'verification_status' => 'approved',
                    'license_number' => 'LIC-2026-' . str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
            $this->command->info('✅ Providers created');

            // Get created providers
            $providers = DB::table('providers')->whereIn('user_id', $users->pluck('id'))->get();

            // Insert Provider Schedules
            $scheduleData = [
                ['sunday', '09:00', '17:00'],
                ['tuesday', '10:00', '18:00'],
                ['thursday', '14:00', '22:00'],
            ];

            foreach ($providers as $provider) {
                foreach ($scheduleData as $schedule) {
                    DB::table('provider_schedules')->insertOrIgnore([
                        'provider_id' => $provider->id,
                        'day' => $schedule[0],
                        'start_time' => $schedule[1],
                        'end_time' => $schedule[2],
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
            $this->command->info('✅ Provider schedules created');

            // Insert Coupons
            DB::table('coupons')->insertOrIgnore([
                ['code' => 'SAVE10', 'type' => 'percentage', 'value' => 10, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['code' => 'FIXED50', 'type' => 'fixed', 'value' => 50, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ]);
            $this->command->info('✅ Coupons created');

            // Insert Content Pages
            DB::table('content_pages')->insertOrIgnore([
                ['title' => 'About Us', 'slug' => 'about-us', 'content' => 'Welcome to our medical platform.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Terms', 'slug' => 'terms', 'content' => 'Terms and conditions.', 'created_at' => now(), 'updated_at' => now()],
            ]);
            $this->command->info('✅ Content pages created');

            $this->command->info('🎉 All test data inserted successfully!');

        } catch (\Exception $e) {
            $this->command->error('❌ Error: ' . $e->getMessage());
        }
    }
}
