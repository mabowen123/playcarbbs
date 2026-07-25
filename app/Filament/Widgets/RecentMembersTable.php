<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentMembersTable extends TableWidget
{
    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('新注册会员')
            ->description('便于识别刷号、空号与资料完善情况')
            ->query(fn (): Builder => User::query()->latest('id')->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('username')
                    ->label('用户名')
                    ->formatStateUsing(fn (?string $state): string => $state ? '@'.$state : '—'),
                TextColumn::make('name')
                    ->label('昵称')
                    ->limit(16),
                TextColumn::make('location')
                    ->label('所在地')
                    ->placeholder('未填')
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('启用')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('注册')
                    ->since(),
            ])
            ->recordUrl(fn (User $record): string => \App\Filament\Resources\Users\UserResource::getUrl('edit', ['record' => $record]));
    }
}
