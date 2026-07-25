<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Filament\Resources\Roles\Tables\RolesTable;
use App\Models\Role;
use App\Support\Rbac\Permissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $navigationLabel = '角色权限';

    protected static ?string $modelLabel = '角色';

    protected static ?string $pluralModelLabel = '角色';

    protected static string|UnitEnum|null $navigationGroup = '系统';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 90;

    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RolesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::ROLES_VIEW) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::ROLES_MANAGE) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth('admin')->user()?->canDo(Permissions::ROLES_MANAGE) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        if ($record->is_system) {
            return false;
        }

        return auth('admin')->user()?->canDo(Permissions::ROLES_MANAGE) ?? false;
    }
}
