<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\WalletTransaction;
use App\Models\User;

class WalletTransactionSeeder extends Seeder
{
    public function run()
    {
        $users = User::all();
        if ($users->isEmpty())
            return;

        foreach ($users as $user) {
            WalletTransaction::create([
                'user_id' => $user->id,
                'amount' => rand(10, 500),
                'type' => rand(0, 1) ? 'deposit' : 'withdrawal',
                'status' => 'completed',
                'description' => 'Test transaction for ' . $user->name,
            ]);
        }
    }
}
