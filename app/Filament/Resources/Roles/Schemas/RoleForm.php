<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('名称')
                    ->required()
                    ->maxLength(100),
                TextInput::make('slug')
                    ->label('标识')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn ($record) => $record?->is_system),
                TextInput::make('description')
                    ->label('说明')
                    ->maxLength(255),
                Toggle::make('is_system')
                    ->label('系统角色')
                    ->disabled()
                    ->dehydrated(),
                CheckboxList::make('permissions')
                    ->label('权限')
                    ->relationship('permissions', 'name')
                    ->columns(2)
                    ->searchable()
                    ->bulkToggleable(),
            ]);
    }
}
