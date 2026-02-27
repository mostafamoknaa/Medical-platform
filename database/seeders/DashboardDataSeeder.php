<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Provider;
use App\Models\Order;
use App\Models\ProviderSchedule;
use App\Models\PayoutRequest;
use App\Models\AdminNotification;
use App\Models\Service;
use Carbon\Carbon;

class DashboardDataSeeder extends Seeder
{
    public function run()
    {
        $providers = Provider::all();
        $users = User::where('role', 'user')->get();
        $services = Service::all();

        if ($providers->isEmpty() || $users->isEmpty() || $services->isEmpty()) {
            $this->command->error('Missing providers, users, or services. Please run DirectSQLSeeder first.');
            return;
        }

        $this->command->info('Seeding Orders for the last 6 months...');
        $statuses = ['completed', 'pending', 'cancelled'];

        // Generate orders for each of the last 6 months
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);

            // Generate multiple orders per month to ensure variety
            for ($j = 0; $j < 10; $j++) {
                $status = $statuses[array_rand($statuses)];
                $createdAt = (clone $month)->startOfMonth()->addDays(rand(0, 27))->addHours(rand(0, 23));

                Order::create([
                    'user_id' => $users->random()->id,
                    'provider_id' => $providers->random()->id,
                    'service_id' => $services->random()->id,
                    'status' => $status,
                    'scheduled_at' => (clone $createdAt)->addDays(1),
                    'address' => 'Test Address ' . rand(1, 100),
                    'payment_method' => 'cash',
                    'payment_status' => $status === 'completed' ? 'paid' : 'pending',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }

        $this->command->info('Seeding Payout Requests...');
        foreach ($providers->take(3) as $provider) {
            PayoutRequest::create([
                'provider_id' => $provider->id,
                'amount' => rand(500, 2000),
                'status' => 'pending',
                'admin_notes' => 'Urgent withdrawal request'
            ]);

            PayoutRequest::create([
                'provider_id' => $provider->id,
                'amount' => rand(100, 500),
                'status' => 'approved',
                'admin_notes' => 'Approved on ' . now()->subDays(2)->toFormattedDateString()
            ]);
        }

        $this->command->info('Seeding Provider Schedules...');
        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];
        foreach ($providers as $provider) {
            // Check if provider already has schedules
            if ($provider->schedules()->count() == 0) {
                foreach ($days as $day) {
                    ProviderSchedule::create([
                        'provider_id' => $provider->id,
                        'day' => $day,
                        'start_time' => '09:00',
                        'end_time' => '17:00'
                    ]);
                }
            }
        }

        $this->command->info('Seeding Admin Notifications...');
        AdminNotification::create([
            'title' => 'New System Update',
            'message' => 'Version 2.0 is now live with advanced analytics.',
            'target' => 'all',
            'sent_at' => now()->subDays(1)
        ]);

        AdminNotification::create([
            'title' => 'Maintenance Alert',
            'message' => 'The system will be down for maintenance tonight at 2 AM.',
            'target' => 'providers',
            'sent_at' => null
        ]);

        $this->command->info('Dashboard data seeded successfully!');
    }
}
