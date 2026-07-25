<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = AdminUser::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => '超级管理员',
                'username' => 'admin',
                'password' => 'password',
                'is_active' => true,
            ],
        );

        $admin->syncRoles(['super_admin']);
    }
}
