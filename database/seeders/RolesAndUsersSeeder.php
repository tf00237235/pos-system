<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndUsersSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'manage products', 'manage inventory', 'manage purchases', 'manage customers',
            'manage suppliers', 'manage users', 'manage settings', 'view reports',
            'access pos', 'manage registers', 'void sales', 'manage sales',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $admin = Role::firstOrCreate(['name' => 'Admin']);
        $admin->syncPermissions($permissions);

        $manager = Role::firstOrCreate(['name' => 'Manager']);
        $manager->syncPermissions([
            'manage products', 'manage inventory', 'manage purchases', 'manage customers',
            'manage suppliers', 'view reports', 'access pos', 'manage registers', 'void sales', 'manage sales',
        ]);

        $cashier = Role::firstOrCreate(['name' => 'Cashier']);
        $cashier->syncPermissions(['access pos', 'manage registers', 'manage customers']);

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@pos.test'],
            ['name' => 'Administrator', 'password' => bcrypt('password'), 'is_active' => true]
        );
        $adminUser->assignRole($admin);

        $managerUser = User::firstOrCreate(
            ['email' => 'manager@pos.test'],
            ['name' => 'Store Manager', 'password' => bcrypt('password'), 'is_active' => true]
        );
        $managerUser->assignRole($manager);

        $cashierUser = User::firstOrCreate(
            ['email' => 'cashier@pos.test'],
            ['name' => 'Cashier One', 'password' => bcrypt('password'), 'is_active' => true]
        );
        $cashierUser->assignRole($cashier);
    }
}
