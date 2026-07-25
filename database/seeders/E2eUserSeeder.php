<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * 主路径联调账号（跳过邮箱验证码）。
 * 用法：php artisan db:seed --class=E2eUserSeeder
 *
 * 密码统一：password
 * - e2e_a@example.com / e2e_a
 * - e2e_b@example.com / e2e_b
 * - e2e_c@example.com / e2e_c
 */
class E2eUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $rows = [
            ['name' => 'E2E 用户A', 'username' => 'e2e_a', 'email' => 'e2e_a@example.com', 'bio' => '联调账号 A'],
            ['name' => 'E2E 用户B', 'username' => 'e2e_b', 'email' => 'e2e_b@example.com', 'bio' => '联调账号 B'],
            ['name' => 'E2E 用户C', 'username' => 'e2e_c', 'email' => 'e2e_c@example.com', 'bio' => '联调账号 C'],
        ];

        foreach ($rows as $row) {
            User::query()->updateOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'username' => $row['username'],
                    'password' => $password,
                    'bio' => $row['bio'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
