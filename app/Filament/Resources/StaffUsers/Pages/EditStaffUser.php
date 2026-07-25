<?php

namespace App\Filament\Resources\StaffUsers\Pages;

use App\Filament\Resources\StaffUsers\StaffUserResource;
use App\Models\AdminUser;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditStaffUser extends EditRecord
{
    protected static string $resource = StaffUserResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var AdminUser $record */
        $record = $this->record;
        $actor = auth('admin')->user();

        if (
            $actor
            && (int) $actor->id === (int) $record->id
            && array_key_exists('is_active', $data)
            && ! $data['is_active']
        ) {
            throw ValidationException::withMessages([
                'is_active' => '不能禁用当前登录的运营账号。',
            ]);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var AdminUser $user */
        $user = $this->record;
        $actor = auth('admin')->user();

        if (
            $actor
            && (int) $actor->id === (int) $user->id
            && $actor->isSuperAdmin()
            && ! $user->fresh()->hasRole('super_admin')
        ) {
            $user->assignRole('super_admin');

            throw ValidationException::withMessages([
                'roles' => '不能移除自己的超级管理员角色。',
            ]);
        }

        if (! $user->roles()->exists()) {
            $user->assignRole('operator');

            throw ValidationException::withMessages([
                'roles' => '运营账号至少需要一个后台角色。',
            ]);
        }

        $user->forgetPermissionCache();
    }
}
