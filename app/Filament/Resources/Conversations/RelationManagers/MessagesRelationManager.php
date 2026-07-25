<?php

namespace App\Filament\Resources\Conversations\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = '会话消息';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('sender.username')->label('发送者'),
                TextColumn::make('body')->label('内容')->wrap()->limit(120),
                TextColumn::make('read_at')->label('已读')->dateTime()->placeholder('未读'),
                TextColumn::make('created_at')->label('时间')->dateTime()->sortable(),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
