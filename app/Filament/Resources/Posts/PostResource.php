<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\Schemas\PostForm;
use App\Filament\Resources\Posts\Tables\PostsTable;
use App\Models\Post;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $navigationLabel = '帖子';

    protected static ?string $modelLabel = '帖子';

    protected static ?string $pluralModelLabel = '帖子';

    protected static ?string $recordTitleAttribute = 'content';

    protected static string|UnitEnum|null $navigationGroup = '内容与用户';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return PostForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PostsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user:id,name,username',
            'topics:id,name',
            'repostOf.user:id,name,username',
            'rootPost.user:id,name,username',
        ]);
    }

    public static function getRecordTitle(?Model $record): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        if (! $record instanceof Post) {
            return parent::getRecordTitle($record);
        }

        return ContentPresentation::postSummary($record, 40);
    }

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::POSTS_VIEW) ?? false;
    }

    public static function canCreate(): bool
    {
        // 帖子正文不可后台编写；发帖仅走 C 端
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth('admin')->user();

        return ($user?->canDo(Permissions::POSTS_UPDATE)
            || $user?->canDo(Permissions::POSTS_HIDE)) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth('admin')->user()?->canDo(Permissions::POSTS_DELETE) ?? false;
    }
}
