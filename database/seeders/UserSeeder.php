<?php

namespace Database\Seeders;

use App\Models\Outlet;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $outlet = Outlet::first();

        $users = [
            [
                'name' => 'Bagus Prasetyo',
                'username' => 'admin',
                'email' => 'admin@washywashy.id',
                'phone' => '081234567890',
                'role' => Role::ADMIN,
            ],
            [
                'name' => 'Sari Wulandari',
                'username' => 'kasir',
                'email' => 'kasir@washywashy.id',
                'phone' => '081234567891',
                'role' => Role::KASIR,
            ],
            [
                'name' => 'Dedi Kurniawan',
                'username' => 'operator',
                'email' => 'operator@washywashy.id',
                'phone' => '081234567892',
                'role' => Role::OPERATOR,
            ],
            // Kasir tambahan supaya laporan per kasir ada pembandingnya.
            [
                'name' => 'Rina Marlina',
                'username' => 'kasir2',
                'email' => 'rina@washywashy.id',
                'phone' => '081234567893',
                'role' => Role::KASIR,
            ],
            [
                'name' => 'Yanto Susilo',
                'username' => 'operator2',
                'email' => 'yanto@washywashy.id',
                'phone' => '081234567894',
                'role' => Role::OPERATOR,
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['username' => $data['username']],
                [
                    'outlet_id' => $outlet?->id,
                    'role_id' => Role::where('slug', $data['role'])->value('id'),
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    // Password demo seragam supaya mudah diuji.
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ],
            );
        }
    }
}
