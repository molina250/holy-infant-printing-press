<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Maria Riza Canal',
                'email' => 'owner@holyinfantpress.com',
                'password' => Hash::make('owner123'),
                'role' => User::ROLE_OWNER,
                'contact_number' => '0917-555-0101',
                'is_active' => true,
            ],
            [
                'name' => 'Elena Santos',
                'email' => 'cashier@holyinfantpress.com',
                'password' => Hash::make('cashier123'),
                'role' => User::ROLE_CASHIER,
                'contact_number' => '0917-555-0102',
                'is_active' => true,
            ],
            [
                'name' => 'Mark Villanueva',
                'email' => 'staff@holyinfantpress.com',
                'password' => Hash::make('staff123'),
                'role' => User::ROLE_STAFF,
                'contact_number' => '0917-555-0103',
                'is_active' => true,
            ],
            [
                'name' => 'Carlo Mendoza',
                'email' => 'inventory@holyinfantpress.com',
                'password' => Hash::make('inventory123'),
                'role' => User::ROLE_INVENTORY,
                'contact_number' => '0917-555-0104',
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                $account
            );
        }
    }
}
