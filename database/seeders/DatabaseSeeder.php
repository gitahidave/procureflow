<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Procurement Officer / Buyer
        User::create([
            'name' => 'David Buyer',
            'email' => 'buyer@procureflow.test',
            'password' => Hash::make('password'),
            'role' => 'buyer',
            'company_name' => 'Global Logistics Ltd',
            'phone_number' => '254712345678',
        ]);

        // 2. Supplier / Vendor
        User::create([
            'name' => 'Acme Supplies',
            'email' => 'supplier@procureflow.test',
            'password' => Hash::make('password'),
            'role' => 'supplier',
            'company_name' => 'Acme Enterprises',
            'phone_number' => '254722334455',
        ]);

        // 3. Finance Admin
        User::create([
            'name' => 'Finance Controller',
            'email' => 'finance@procureflow.test',
            'password' => Hash::make('password'),
            'role' => 'finance_admin',
            'company_name' => 'ProcureFlow Corp Finance',
            'phone_number' => '254733445566',
        ]);
    }
}
