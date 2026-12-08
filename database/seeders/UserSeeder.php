<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Admin RAVUEL', 'admin@ravuel.id', UserRole::Admin, null],
            ['Operator RAVUEL', 'operator@ravuel.id', UserRole::Operator, null],
            ['Customer One', 'customer1@ravuel.id', UserRole::Customer, 'PT Nusantara Export'],
            ['Customer Two', 'customer2@ravuel.id', UserRole::Customer, 'CV Samudra Trading'],
        ];

        foreach ($accounts as [$name, $email, $role, $company]) {
            $user = User::firstOrNew(['email' => $email]);

            $user->forceFill([
                'name' => $name,
                'password' => 'password',
                'role' => $role,
                'company_name' => $company,
                'email_verified_at' => now(),
            ])->save();
        }
    }
}