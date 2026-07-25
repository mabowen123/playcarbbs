<?php

namespace App\Filament\Resources\StaffUsers\Schemas;

use App\Models\AdminUser;
use App\Support\Rbac\Permissions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class StaffUserForm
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
                    ->unique(table: AdminUser::class, ignoreRecord: true),
                TextInput::make('email')
                    ->label('邮箱')
                    ->email()
                    ->required()
                    ->unique(table: AdminUser::class, ignoreRecord: true),
                TextInput::make('password')
                    ->label('密码')
                    ->password()
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
                Select::make('roles')
                    ->label('后台角色')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->required()
                    ->minItems(1)
                    ->helperText('至少选择一个角色。运营账号与 C 端会员分表，不会降为会员。'),
                Toggle::make('is_active')
                    ->label('启用')
                    ->default(true)
                    ->visible(fn () => auth('admin')->user()?->canDo(Permissions::USERS_BAN) ?? false)
                    ->helperText('禁用后无法登录后台。不可禁用当前登录账号。'),
            ]);
    }
}
