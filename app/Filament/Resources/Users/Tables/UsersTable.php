<?php

namespace App\Filament\Resources\Users\Tables;

use App\Support\Rbac\Permissions;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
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
                TextColumn::make('account_type')
                    ->label('类型')
                    ->badge()
                    ->state('会员')
                    ->color('gray'),
                IconColumn::make('is_active')->label('启用')->boolean(),
                TextColumn::make('created_at')->label('注册时间')->dateTime()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('启用状态'),
            ])
            ->emptyStateHeading('暂无会员用户')
            ->emptyStateDescription('C 端注册或在此创建的账号会出现在这里（无后台角色）。')
            ->recordActions([
                EditAction::make()->label('编辑'),
                Action::make('ban')
                    ->label('禁用')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('禁用该会员？')
                    ->modalDescription('禁用后无法登录、发帖、私信。')
                    ->visible(fn ($record) => $record->is_active
                        && (auth('admin')->user()?->canDo(Permissions::USERS_BAN) ?? false))
                    ->action(function ($record): void {
                        $record->update(['is_active' => false]);
                        Notification::make()->title('已禁用会员')->success()->send();
                    }),
                Action::make('unban')
                    ->label('启用')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => ! $record->is_active
                        && (auth('admin')->user()?->canDo(Permissions::USERS_BAN) ?? false))
                    ->action(function ($record): void {
                        $record->update(['is_active' => true]);
                        Notification::make()->title('已启用会员')->success()->send();
                    }),
            ]);
    }
}
