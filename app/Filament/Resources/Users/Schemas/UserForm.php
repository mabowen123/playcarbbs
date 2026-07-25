<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Support\Rbac\Permissions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

/**
 * 会员用户表单：仅 C 端字段，无角色/后台权限。
 */
class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('昵称')
                    ->required()
                    ->maxLength(100),
                TextInput::make('username')
                    ->label('用户名')
                    ->required()
                    ->maxLength(30)
                    ->unique(table: User::class, ignoreRecord: true),
                TextInput::make('email')
                    ->label('邮箱')
                    ->email()
                    ->required()
                    ->unique(table: User::class, ignoreRecord: true),
                TextInput::make('password')
                    ->label('密码')
                    ->password()
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('bio')
                    ->label('简介')
                    ->maxLength(500)
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('用户简介由本人维护，后台不可改。'),
                Toggle::make('is_active')
                    ->label('启用')
                    ->default(true)
                    ->visible(fn () => auth('admin')->user()?->canDo(Permissions::USERS_BAN) ?? false)
                    ->helperText('禁用后无法登录、发帖、私信。'),
            ]);
    }
}
