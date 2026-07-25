<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use App\Support\Rbac\Permissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * C 端会员用户（users 表，与 admin_users 无关）。
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = '会员用户';

    protected static ?string $modelLabel = '会员用户';

    protected static ?string $pluralModelLabel = '会员用户';

    protected static ?string $slug = 'members';

    protected static string|UnitEnum|null $navigationGroup = '内容与用户';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::USERS_VIEW) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::USERS_UPDATE) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth('admin')->user();

        return ($user?->canDo(Permissions::USERS_UPDATE)
            || $user?->canDo(Permissions::USERS_BAN)) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
