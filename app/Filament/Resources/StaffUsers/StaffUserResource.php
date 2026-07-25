<?php

namespace App\Filament\Resources\StaffUsers;

use App\Filament\Resources\StaffUsers\Pages\CreateStaffUser;
use App\Filament\Resources\StaffUsers\Pages\EditStaffUser;
use App\Filament\Resources\StaffUsers\Pages\ListStaffUsers;
use App\Filament\Resources\StaffUsers\Schemas\StaffUserForm;
use App\Filament\Resources\StaffUsers\Tables\StaffUsersTable;
use App\Models\AdminUser;
use App\Support\Rbac\Permissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * 后台运营账号（admin_users 表）。
 */
class StaffUserResource extends Resource
{
    protected static ?string $model = AdminUser::class;

    protected static ?string $navigationLabel = '运营账号';

    protected static ?string $modelLabel = '运营账号';

    protected static ?string $pluralModelLabel = '运营账号';

    protected static ?string $slug = 'staff-users';

    protected static string|UnitEnum|null $navigationGroup = '系统';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?int $navigationSort = 80;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('roles');
    }

    public static function form(Schema $schema): Schema
    {
        return StaffUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StaffUsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaffUsers::route('/'),
            'create' => CreateStaffUser::route('/create'),
            'edit' => EditStaffUser::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::USERS_ASSIGN_ROLES) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::USERS_ASSIGN_ROLES) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth('admin')->user()?->canDo(Permissions::USERS_ASSIGN_ROLES) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
