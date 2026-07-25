<?php

namespace Tests\Feature;

use App\Filament\Resources\StaffUsers\StaffUserResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\AdminUser;
use App\Models\User;
use App\Support\Rbac\Permissions;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserSplitTest extends TestCase
{
    use RefreshDatabase;

    public function test_resource_queries_and_permissions_are_decoupled(): void
    {
        $this->seed(RbacSeeder::class);

        $member = User::factory()->create(['username' => 'c_user', 'email' => 'c@example.com']);
        $staff = AdminUser::factory()->create(['username' => 'ops', 'email' => 'ops@example.com']);
        $staff->assignRole('operator');

        $super = AdminUser::factory()->create(['username' => 'root', 'email' => 'root@example.com']);
        $super->assignRole('super_admin');

        $moderator = AdminUser::factory()->create(['username' => 'mod', 'email' => 'mod@example.com']);
        $moderator->assignRole('moderator');

        $this->assertTrue(
            UserResource::getEloquentQuery()->whereKey($member->id)->exists()
        );
        // C 端表与运营表 id 空间独立；运营不应出现在会员资源
        $this->assertFalse(
            UserResource::getEloquentQuery()->where('email', 'ops@example.com')->exists()
        );
        $this->assertTrue(
            StaffUserResource::getEloquentQuery()->whereKey($staff->id)->exists()
        );
        $this->assertFalse(
            StaffUserResource::getEloquentQuery()->where('email', 'c@example.com')->exists()
        );

        $this->actingAs($super, 'admin');
        $this->assertTrue(UserResource::canViewAny());
        $this->assertTrue(StaffUserResource::canViewAny());
        $this->assertTrue(StaffUserResource::canCreate());

        $this->actingAs($moderator, 'admin');
        $this->assertTrue($moderator->canDo(Permissions::USERS_VIEW));
        $this->assertFalse($moderator->canDo(Permissions::USERS_ASSIGN_ROLES));
        $this->assertTrue(UserResource::canViewAny());
        $this->assertFalse(StaffUserResource::canViewAny());
        $this->assertFalse(StaffUserResource::canEdit($staff));
    }
}
