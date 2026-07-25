<?php

namespace App\Filament\Resources\StaffUsers\Tables;

use App\Support\Rbac\Permissions;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StaffUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('username')->label('用户名')->searchable(),
                TextColumn::make('name')->label('昵称')->searchable(),
                TextColumn::make('email')->label('邮箱')->searchable(),
                TextColumn::make('roles.name')
                    ->label('角色')
                    ->badge()
                    ->color('warning'),
                IconColumn::make('is_active')->label('启用')->boolean(),
                IconColumn::make('can_access_admin')
                    ->label('可进后台')
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->canAccessAdmin()),
                TextColumn::make('created_at')->label('创建时间')->dateTime()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('启用状态'),
            ])
            ->emptyStateHeading('暂无运营账号')
            ->emptyStateDescription('在此创建运营账号并分配后台角色（admin_users 表）。')
            ->recordActions([
                EditAction::make()->label('编辑'),
                Action::make('ban')
                    ->label('禁用')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('禁用该运营账号？')
                    ->modalDescription('禁用后无法登录后台。')
                    ->visible(function ($record) {
                        if (! $record->is_active) {
                            return false;
                        }
                        if (! (auth('admin')->user()?->canDo(Permissions::USERS_BAN) ?? false)) {
                            return false;
                        }

                        return (int) auth('admin')->id() !== (int) $record->id;
                    })
                    ->action(function ($record): void {
                        $record->update(['is_active' => false]);
                        Notification::make()->title('已禁用运营账号')->success()->send();
                    }),
                Action::make('unban')
                    ->label('启用')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => ! $record->is_active
                        && (auth('admin')->user()?->canDo(Permissions::USERS_BAN) ?? false))
                    ->action(function ($record): void {
                        $record->update(['is_active' => true]);
                        Notification::make()->title('已启用运营账号')->success()->send();
                    }),
            ]);
    }
}
