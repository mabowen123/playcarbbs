<?php

namespace App\Providers;

use App\Support\Rbac\Permissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 后台权限：Gate::authorize('posts.hide') 或 $user->can('posts.hide')
        foreach (Permissions::allSlugs() as $slug) {
            Gate::define($slug, function ($user) use ($slug) {
                return method_exists($user, 'hasPermissionTo')
                    && $user->hasPermissionTo($slug);
            });
        }

        Gate::before(function ($user, string $ability) {
            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin() && $user->is_active) {
                return true;
            }

            return null;
        });
    }
}
