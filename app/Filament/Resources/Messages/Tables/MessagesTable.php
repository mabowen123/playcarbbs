<?php

namespace App\Filament\Resources\Messages\Tables;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('conversation_id')
                    ->label('会话 ID')
                    ->sortable()
                    ->searchable()
                    ->url(fn ($record) => route('filament.admin.resources.conversations.view', ['record' => $record->conversation_id]))
                    ->color('primary'),
                TextColumn::make('sender.username')->label('发送者')->searchable(),
                TextColumn::make('conversation.userLow.username')->label('用户 A')->toggleable(),
                TextColumn::make('conversation.userHigh.username')->label('用户 B')->toggleable(),
                TextColumn::make('body')->label('内容')->limit(60)->wrap()->searchable(),
                TextColumn::make('read_at')
                    ->label('已读时间')
                    ->dateTime()
                    ->placeholder('未读')
                    ->sortable(),
                TextColumn::make('created_at')->label('发送时间')->dateTime()->sortable(),
            ])
            ->filters([
                Filter::make('unread')
                    ->label('仅未读')
                    ->query(fn (Builder $query): Builder => $query->whereNull('read_at')),
                Filter::make('conversation_id')
                    ->label('会话 ID')
                    ->schema([
                        TextInput::make('id')->label('会话 ID')->numeric(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $id = $data['id'] ?? null;
                        if ($id === null || $id === '') {
                            return $query;
                        }

                        return $query->where('conversation_id', (int) $id);
                    }),
                Filter::make('sender')
                    ->label('发送者')
                    ->schema([
                        TextInput::make('username')->label('用户名')->placeholder('精确匹配'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $username = trim((string) ($data['username'] ?? ''));
                        if ($username === '') {
                            return $query;
                        }

                        return $query->whereHas('sender', fn (Builder $q) => $q->where('username', $username));
                    }),
                Filter::make('participant')
                    ->label('会话参与者')
                    ->schema([
                        TextInput::make('username')->label('用户名')->placeholder('会话任一方 username'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $username = trim((string) ($data['username'] ?? ''));
                        if ($username === '') {
                            return $query;
                        }

                        return $query->whereHas('conversation', function (Builder $q) use ($username) {
                            $q->whereHas('userLow', fn (Builder $u) => $u->where('username', $username))
                                ->orWhereHas('userHigh', fn (Builder $u) => $u->where('username', $username));
                        });
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('查看'),
                Action::make('openConversation')
                    ->label('会话')
                    ->url(fn ($record) => route('filament.admin.resources.conversations.view', ['record' => $record->conversation_id]))
                    ->icon('heroicon-o-chat-bubble-left-ellipsis'),
            ])
            ->toolbarActions([]);
    }
}
