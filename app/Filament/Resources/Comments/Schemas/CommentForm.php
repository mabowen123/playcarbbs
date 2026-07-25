<?php

namespace App\Filament\Resources\Comments\Schemas;

use App\Enums\Content\CommentStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CommentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('评论内容与治理')
                    ->description('正文只读；可改可见状态。树结构字段只读。')
                    ->columns(2)
                    ->schema([
                        Textarea::make('content')
                            ->label('评论内容')
                            ->rows(6)
                            ->columnSpanFull()
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('评论正文由用户发布，后台仅可查看，不可修改；请用隐藏/删除治理。'),
                        Select::make('status')
                            ->label('状态')
                            ->options(CommentStatus::options())
                            ->required()
                            ->native(false)
                            ->disabled(fn (): bool => ! (auth('admin')->user()?->canDo(Permissions::COMMENTS_HIDE) ?? false))
                            ->helperText('隐藏后 C 端默认不可见。'),
                        TextEntry::make('depth_display')
                            ->label('楼层深度')
                            ->state(function (?Comment $record): string {
                                if (! $record) {
                                    return '—';
                                }
                                $depth = (int) $record->depth;

                                return $depth === 0 ? '顶层评论' : "第 {$depth} 层回复";
                            })
                            ->badge()
                            ->visibleOn('edit'),
                    ]),
                Section::make('所属关系')
                    ->description('点击可跳转帖子 / 会员 / 父评论。')
                    ->columns(2)
                    ->schema([
                        Select::make('post_id')
                            ->label('所属帖子')
                            ->relationship('post', 'id')
                            ->getOptionLabelFromRecordUsing(
                                fn (Post $record): string => ContentPresentation::postSummary($record, 60)
                            )
                            ->searchable()
                            ->required()
                            ->visibleOn('create')
                            ->helperText('按帖子正文摘要选择，不展示裸 ID。'),
                        Select::make('user_id')
                            ->label('评论用户')
                            ->relationship('user', 'username')
                            ->getOptionLabelFromRecordUsing(
                                fn (User $record): string => ContentPresentation::userLabel($record)
                            )
                            ->searchable(['username', 'name', 'email'])
                            ->required()
                            ->visibleOn('create'),
                        TextEntry::make('post_jump')
                            ->label('所属帖子')
                            ->state(fn (?Comment $record): string => ContentPresentation::postSummary($record?->post, 100))
                            ->url(fn (?Comment $record): ?string => ContentPresentation::postUrl($record?->post))
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                        TextEntry::make('user_jump')
                            ->label('评论用户')
                            ->state(fn (?Comment $record): string => ContentPresentation::userLabel($record?->user))
                            ->url(fn (?Comment $record): ?string => ContentPresentation::userUrl($record?->user))
                            ->visibleOn('edit'),
                        TextEntry::make('parent_jump')
                            ->label('回复对象')
                            ->state(function (?Comment $record): string {
                                if (! $record?->parent_id) {
                                    return '顶层评论（非回复）';
                                }

                                $parent = $record->parent;
                                $who = ContentPresentation::userLabel($parent?->user);

                                return $who.'：'.ContentPresentation::commentSummary($parent, 60);
                            })
                            ->url(fn (?Comment $record): ?string => ContentPresentation::commentUrl($record?->parent))
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                        Select::make('parent_id')
                            ->label('父评论')
                            ->relationship('parent', 'id')
                            ->getOptionLabelFromRecordUsing(
                                fn (Comment $record): string => ContentPresentation::userLabel($record->user)
                                    .'：'.ContentPresentation::commentSummary($record, 40)
                            )
                            ->searchable()
                            ->visibleOn('create')
                            ->helperText('可选；留空表示顶层评论。'),
                    ]),
                Section::make('系统字段（只读）')
                    ->description('树路径等技术字段不在后台展示；计数由业务维护。')
                    ->columns(3)
                    ->visibleOn('edit')
                    ->schema([
                        TextInput::make('likes_count')
                            ->label('点赞数')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('replies_count')
                            ->label('子回复数')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),
                        TextEntry::make('created_at_display')
                            ->label('发表时间')
                            ->state(fn (?Comment $record): string => $record?->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s') ?? '—'),
                    ]),
            ]);
    }
}
