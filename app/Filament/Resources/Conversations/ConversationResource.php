<?php

namespace App\Filament\Resources\Conversations;

use App\Filament\Resources\Conversations\Pages\ListConversations;
use App\Filament\Resources\Conversations\Pages\ViewConversation;
use App\Filament\Resources\Conversations\RelationManagers\MessagesRelationManager;
use App\Filament\Resources\Conversations\Tables\ConversationsTable;
use App\Models\Conversation;
use App\Support\Rbac\Permissions;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ConversationResource extends Resource
{
    protected static ?string $model = Conversation::class;

    protected static ?string $navigationLabel = '会话稽查';

    protected static ?string $modelLabel = '会话';

    protected static ?string $pluralModelLabel = '会话';

    protected static string|UnitEnum|null $navigationGroup = '内容与用户';

    protected static ?int $navigationSort = 39;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('id')->label('会话 ID'),
            TextEntry::make('userLow.username')->label('用户 A（low）'),
            TextEntry::make('userHigh.username')->label('用户 B（high）'),
            TextEntry::make('messages_count')->label('消息数'),
            TextEntry::make('last_message_at')->label('最后消息时间')->dateTime()->placeholder('—'),
            TextEntry::make('created_at')->label('创建时间')->dateTime(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ConversationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MessagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConversations::route('/'),
            'view' => ViewConversation::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['userLow', 'userHigh'])
            ->withCount('messages');
    }

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::MESSAGES_VIEW) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
