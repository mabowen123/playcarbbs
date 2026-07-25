<?php

namespace App\Models\Concerns;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Rbac\Permissions;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

/**
 * 仅挂在后台运营模型（AdminUser）上。
 * 授权路径：admin_user → roles → permissions（不做用户直接授权表）。
 */
trait HasRoles
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'admin_user_role', 'admin_user_id', 'role_id')
            ->withTimestamps();
    }

    public function assignRole(string|Role ...$roles): static
    {
        $ids = collect($roles)->map(function (string|Role $role) {
            if ($role instanceof Role) {
                return $role->id;
            }

            return Role::query()->where('slug', $role)->firstOrFail()->id;
        })->all();

        $this->roles()->syncWithoutDetaching($ids);
        $this->forgetPermissionCache();

        return $this;
    }

    public function syncRoles(array $roleSlugs): static
    {
        $ids = Role::query()->whereIn('slug', $roleSlugs)->pluck('id')->all();
        $this->roles()->sync($ids);
        $this->forgetPermissionCache();

        return $this;
    }

    public function hasRole(string $roleSlug): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('slug', $roleSlug);
        }

        return $this->roles()->where('slug', $roleSlug)->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function hasPermissionTo(string $permissionSlug): bool
    {
        if (! ($this->is_active ?? true)) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($permissionSlug, $this->allPermissionSlugs(), true);
    }

    public function canDo(string $permissionSlug): bool
    {
        return $this->hasPermissionTo($permissionSlug);
    }

    public function canAccessAdmin(): bool
    {
        return ($this->is_active ?? true) && $this->hasPermissionTo(Permissions::DASHBOARD_VIEW);
    }

    /**
     * @return list<string>
     */
    public function allPermissionSlugs(): array
    {
        return Cache::remember($this->permissionCacheKey(), now()->addMinutes(30), function () {
            return Permission::query()
                ->whereHas('roles.adminUsers', fn ($q) => $q->where('admin_users.id', $this->getKey()))
                ->pluck('slug')
                ->unique()
                ->values()
                ->all();
        });
    }

    public function forgetPermissionCache(): void
    {
        Cache::forget($this->permissionCacheKey());
    }

    protected function permissionCacheKey(): string
    {
        return 'admin_user:'.$this->getKey().':permission_slugs';
    }
}
