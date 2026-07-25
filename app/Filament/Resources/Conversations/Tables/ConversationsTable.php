<?php

namespace App\Filament\Resources\Conversations\Tables;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ConversationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('last_message_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('会话 ID')->sortable(),
                TextColumn::make('userLow.username')->label('用户 A')->searchable(),
                TextColumn::make('userHigh.username')->label('用户 B')->searchable(),
                TextColumn::make('messages_count')->label('消息数')->sortable(),
                TextColumn::make('last_message_at')->label('最后消息')->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('created_at')->label('创建时间')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('participant')
                    ->label('参与用户')
                    ->schema([
                        TextInput::make('username')
                            ->label('用户名')
                            ->placeholder('精确匹配 username'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $username = trim((string) ($data['username'] ?? ''));
                        if ($username === '') {
                            return $query;
                        }

                        return $query->where(function (Builder $q) use ($username) {
                            $q->whereHas('userLow', fn (Builder $u) => $u->where('username', $username))
                                ->orWhereHas('userHigh', fn (Builder $u) => $u->where('username', $username));
                        });
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('查看消息'),
            ])
            ->toolbarActions([]);
    }
}
