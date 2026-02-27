<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Provider;
use App\Models\ProviderSchedule;
use App\Models\Order;
use App\Models\Department;
use App\Models\Specialty;
use App\Models\Service;
use App\Models\Coupon;
use App\Models\ContentPage;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🌱 Starting to seed database...');

        // 1. Create Departments and Specialties
        $this->command->info('Creating departments and specialties...');
        $departments = [
            ['name' => 'Dentistry', 'name_en' => 'Dentistry', 'name_ar' => 'طب الأسنان'],
            ['name' => 'Cardiology', 'name_en' => 'Cardiology', 'name_ar' => 'أمراض القلب'],
            ['name' => 'Dermatology', 'name_en' => 'Dermatology', 'name_ar' => 'الأمراض الجلدية'],
        ];

        foreach ($departments as $deptData) {
            $dept = Department::firstOrCreate(
                ['name_en' => $deptData['name_en']],
                $deptData
            );

            // Create specialties for each department
            $specialty = Specialty::firstOrCreate(
                ['name_en' => 'General ' . $deptData['name_en'], 'department_id' => $dept->id],
                [
                    'name' => 'General ' . $deptData['name'],
                    'name_ar' => 'عام ' . $deptData['name_ar'],
                    'department_id' => $dept->id
                ]
            );

            // Create services for each specialty
            Service::firstOrCreate(
                ['name' => $deptData['name'] . ' Consultation', 'specialty_id' => $specialty->id],
                ['base_price' => rand(200, 500)]
            );
        }

        // 2. Create Users and Providers with Schedules
        $this->command->info('Creating users and providers...');
        $providerNames = [
            'Dr. Ahmed Hassan',
            'Dr. Sara Mohamed',
            'Dr. Khaled Ali',
            'Dr. Fatma Ibrahim',
            'Dr. Omar Youssef',
        ];

        $allDepartments = Department::all();
        $allSpecialties = Specialty::all();

        foreach ($providerNames as $index => $name) {
            $user = User::create([
                'name' => $name,
                'phone' => '0101234' . str_pad($index, 4, '0', STR_PAD_LEFT),
                'password' => Hash::make('password123'),
                'role' => 'provider',
            ]);

            $provider = Provider::create([
                'user_id' => $user->id,
                'provider_type' => 'doctor',
                'department_id' => $allDepartments->random()->id,
                'specialty_id' => $allSpecialties->random()->id,
                'license_number' => 'LIC-' . str_pad($index + 1, 5, '0', STR_PAD_LEFT),
                'verification_status' => 'approved',
                'wallet_balance' => rand(1000, 5000),
            ]);

            // Add schedules for each provider
            $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];
            foreach (array_slice($days, 0, 3) as $day) {
                ProviderSchedule::create([
                    'provider_id' => $provider->id,
                    'day' => $day,
                    'start_time' => '09:00',
                    'end_time' => '17:00'
                ]);
            }
        }

        // 3. Create regular users
        $this->command->info('Creating regular users...');
        for ($i = 0; $i < 20; $i++) {
            User::create([
                'name' => 'User ' . ($i + 1),
                'phone' => '0102000' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'password' => Hash::make('password123'),
                'role' => 'user',
            ]);
        }

        // 4. Create Orders
        $this->command->info('Creating orders...');
        $users = User::where('role', 'user')->get();
        $providers = Provider::all();
        $services = Service::all();
        $statuses = ['completed', 'pending', 'cancelled'];

        for ($i = 0; $i < 50; $i++) {
            $status = $statuses[array_rand($statuses)];
            $scheduledAt = Carbon::now()->subMonths(rand(0, 5))->subDays(rand(1, 28));

            Order::create([
                'user_id' => $users->random()->id,
                'provider_id' => $providers->random()->id,
                'service_id' => $services->random()->id,
                'status' => $status,
                'scheduled_at' => $scheduledAt,
                'address' => 'Sample Address ' . $i,
                'payment_method' => 'cash',
                'payment_status' => $status === 'completed' ? 'paid' : 'pending',
                'created_at' => $scheduledAt->subHours(rand(1, 24)),
            ]);
        }

        // 5. Create Wallet Transactions
        $this->command->info('Creating wallet transactions...');
        foreach ($users->take(10) as $user) {
            WalletTransaction::create([
                'user_id' => $user->id,
                'amount' => rand(100, 500),
                'type' => 'deposit',
                'description' => 'Dummy deposit',
                'status' => 'completed'
            ]);
        }

        // 6. Create Coupons
        $this->command->info('Creating coupons...');
        Coupon::firstOrCreate(['code' => 'SAVE10'], ['type' => 'percentage', 'value' => 10, 'is_active' => true]);
        Coupon::firstOrCreate(['code' => 'FIXED50'], ['type' => 'fixed', 'value' => 50, 'is_active' => true]);

        // 7. Create Content Pages
        $this->command->info('Creating content pages...');
        ContentPage::firstOrCreate(['slug' => 'about-us'], ['title' => 'About Us', 'content' => 'Sample info about us.']);
        ContentPage::firstOrCreate(['slug' => 'terms'], ['title' => 'Terms', 'content' => 'Sample terms.']);

        $this->command->info('✅ Database seeding completed successfully!');
    }
}
