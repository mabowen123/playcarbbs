<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Rbac\Permissions;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Permissions::definitions() as $definition) {
            Permission::query()->updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name' => $definition['name'],
                    'group' => $definition['group'],
                    'description' => $definition['description'] ?? null,
                ],
            );
        }

        foreach (Permissions::roleMatrix() as $slug => $meta) {
            /** @var Role $role */
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $meta['name'],
                    'description' => null,
                    'is_system' => true,
                ],
            );

            $permissionIds = Permission::query()
                ->whereIn('slug', $meta['permissions'])
                ->pluck('id')
                ->all();

            $role->permissions()->sync($permissionIds);
        }
    }
}
