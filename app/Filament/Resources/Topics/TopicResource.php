<?php

namespace App\Filament\Resources\Topics;

use App\Filament\Resources\Topics\Pages\CreateTopic;
use App\Filament\Resources\Topics\Pages\EditTopic;
use App\Filament\Resources\Topics\Pages\ListTopics;
use App\Filament\Resources\Topics\Schemas\TopicForm;
use App\Filament\Resources\Topics\Tables\TopicsTable;
use App\Models\Topic;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TopicResource extends Resource
{
    protected static ?string $model = Topic::class;

    protected static ?string $navigationLabel = '话题';

    protected static ?string $modelLabel = '话题';

    protected static ?string $pluralModelLabel = '话题';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|UnitEnum|null $navigationGroup = '内容与用户';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return TopicForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TopicsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTopics::route('/'),
            'create' => CreateTopic::route('/create'),
            'edit' => EditTopic::route('/{record}/edit'),
        ];
    }

    public static function getRecordTitle(?Model $record): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        if (! $record instanceof Topic) {
            return parent::getRecordTitle($record);
        }

        return ContentPresentation::topicLabel($record->name);
    }

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::TOPICS_VIEW) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::TOPICS_UPDATE) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth('admin')->user();

        return ($user?->canDo(Permissions::TOPICS_UPDATE)
            || $user?->canDo(Permissions::TOPICS_BLOCK)) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth('admin')->user()?->canDo(Permissions::TOPICS_UPDATE) ?? false;
    }
}
