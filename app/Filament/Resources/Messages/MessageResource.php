<?php

namespace App\Filament\Resources\Messages;

use App\Filament\Resources\Messages\Pages\ListMessages;
use App\Filament\Resources\Messages\Pages\ViewMessage;
use App\Filament\Resources\Messages\Tables\MessagesTable;
use App\Models\Message;
use App\Support\Rbac\Permissions;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MessageResource extends Resource
{
    protected static ?string $model = Message::class;

    protected static ?string $navigationLabel = '私信稽查';

    protected static ?string $modelLabel = '私信';

    protected static ?string $pluralModelLabel = '私信';

    protected static string|UnitEnum|null $navigationGroup = '内容与用户';

    protected static ?int $navigationSort = 40;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')->label('ID'),
                TextEntry::make('conversation_id')->label('会话 ID'),
                TextEntry::make('sender.username')->label('发送者'),
                TextEntry::make('body')->label('内容')->columnSpanFull(),
                TextEntry::make('read_at')->label('已读时间')->dateTime()->placeholder('未读'),
                TextEntry::make('created_at')->label('发送时间')->dateTime(),
                TextEntry::make('conversation.userLow.username')->label('会话用户 A'),
                TextEntry::make('conversation.userHigh.username')->label('会话用户 B'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return MessagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMessages::route('/'),
            'view' => ViewMessage::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->with(['sender', 'conversation.userLow', 'conversation.userHigh']);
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
