<?php

namespace Tests\Unit;

use App\Models\AdminUser;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_roles_and_access(): void
    {
        $this->seed(RbacSeeder::class);

        $admin = AdminUser::factory()->create(['email' => 's1@example.com', 'username' => 'staff1']);
        $admin->assignRole('super_admin');

        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue($admin->canAccessAdmin());
        $this->assertTrue($admin->hasPermissionTo('dashboard.view'));
    }

    public function test_inactive_admin_cannot_access(): void
    {
        $this->seed(RbacSeeder::class);

        $admin = AdminUser::factory()->create(['is_active' => false]);
        $admin->assignRole('super_admin');

        $this->assertFalse($admin->canAccessAdmin());
        $this->assertFalse($admin->hasPermissionTo('posts.view'));
    }
}
