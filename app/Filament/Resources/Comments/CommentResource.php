<?php

namespace App\Filament\Resources\Comments;

use App\Filament\Resources\Comments\Pages\CreateComment;
use App\Filament\Resources\Comments\Pages\EditComment;
use App\Filament\Resources\Comments\Pages\ListComments;
use App\Filament\Resources\Comments\Schemas\CommentForm;
use App\Filament\Resources\Comments\Tables\CommentsTable;
use App\Models\Comment;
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

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static ?string $navigationLabel = '评论';

    protected static ?string $modelLabel = '评论';

    protected static ?string $pluralModelLabel = '评论';

    protected static ?string $recordTitleAttribute = 'content';

    protected static string|UnitEnum|null $navigationGroup = '内容与用户';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 25;

    public static function form(Schema $schema): Schema
    {
        return CommentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComments::route('/'),
            'create' => CreateComment::route('/create'),
            'edit' => EditComment::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user:id,name,username',
            'post.user:id,name,username',
            'parent.user:id,name,username',
        ]);
    }

    public static function getRecordTitle(?Model $record): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        if (! $record instanceof Comment) {
            return parent::getRecordTitle($record);
        }

        return ContentPresentation::commentSummary($record, 40);
    }

    public static function canViewAny(): bool
    {
        return auth('admin')->user()?->canDo(Permissions::COMMENTS_VIEW) ?? false;
    }

    public static function canCreate(): bool
    {
        // 评论应由 C 端产生；后台不开放手工灌水创建
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth('admin')->user();

        // 仅「查看」不能改；隐藏/删除权限可进详情治理
        return ($user?->canDo(Permissions::COMMENTS_HIDE)
            || $user?->canDo(Permissions::COMMENTS_DELETE)) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth('admin')->user()?->canDo(Permissions::COMMENTS_DELETE) ?? false;
    }
}
