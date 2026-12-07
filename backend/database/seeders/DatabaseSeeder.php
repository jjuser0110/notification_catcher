<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\MasterSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Master rate bands (payin 100/98/95, payout 0/2/5).
        MasterSetting::current();

        // Banks (name => bank_code used in payout / FPS QR).
        $banks = ['FPS' => '935'];
        foreach ($banks as $name => $code) {
            Bank::firstOrCreate(['name' => $name], ['code' => $code, 'is_active' => true]);
        }

        // Super admin login (from .env ADMIN_USERNAME / ADMIN_PASSWORD).
        $username = env('ADMIN_USERNAME', 'superadmin');
        $password = env('ADMIN_PASSWORD');

        if (! $password) {
            $this->command->warn('ADMIN_PASSWORD not set in .env — skipping superadmin.');
            return;
        }

        User::updateOrCreate(
            ['username' => $username],
            [
                'name' => 'Super Admin',
                'password' => Hash::make($password),
                'role' => User::ROLE_SUPERADMIN,
                'is_active' => true,
            ],
        );

        $this->command->info("Superadmin '{$username}' ready; ".count($banks).' banks seeded.');
    }
}
