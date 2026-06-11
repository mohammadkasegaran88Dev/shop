<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $permissions = ['manage-products', 'manage-orders', 'manage-users', 'manage-categories'];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $adminRole->syncPermissions($permissions);
        $customerRole = Role::firstOrCreate(['name' => 'customer']);

        User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com'])
            ->assignRole($customerRole);

        User::factory()->create(['name' => 'Admin User', 'email' => 'admin@example.com'])
            ->assignRole($adminRole);

        $this->call([CategorySeeder::class, ProductSeeder::class]);
    }

}
