<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserRoleSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cache permission
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $users = [
            // ================= SUPERADMIN =================
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@example.com',
                'role' => 'superadmin',
            ],

            // ================= OPERATOR REGION =================
            [
                'name' => 'Operator Region Pantura Timur',
                'email' => 'operator.region@example.com',
                'role' => 'operatorRegion',
            ],

            // ================= OPERATOR DAPUR =================
            [
                'name' => 'Operator Dapur DPR12',
                'email' => 'operator.dapur12@example.com',
                'role' => 'operatorDapur',
            ],

            [
                'name' => 'Operator Dapur DPR13',
                'email' => 'operator.dapur13@example.com',
                'role' => 'operatorDapur',
            ],

            // ================= OPERATOR KOPERASI =================
            [
                'name' => 'Operator Koperasi',
                'email' => 'koperasi@example.com',
                'role' => 'operatorkoperasi',
            ],

            // ================= MITRA =================
            [
                'name' => 'Mitra Vendor',
                'email' => 'mitra@example.com',
                'role' => 'mitra',
            ],

            // ================= KARYAWAN =================
            [
                'name' => 'Karyawan',
                'email' => 'karyawan@gmail.com',
                'role' => 'karyawan',
            ],
        ];

        foreach ($users as $data) {
            Role::firstOrCreate([
                'name' => $data['role'],
                'guard_name' => 'web',
            ]);

            $user = User::updateOrCreate(
                [
                    'email' => $data['email']
                ],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'status' => 'disetujui',
                ]
            );

            // Assign Role
            $user->syncRoles([$data['role']]);
        }
    }
}