<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Enums\Content\PostStatus;
use App\Enums\Content\PostType;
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

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('内容与治理')
                    ->description('正文只读；可改发布状态。结构与计数由系统维护。')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('作者')
                            ->relationship('user', 'username')
                            ->getOptionLabelFromRecordUsing(
                                fn (User $record): string => ContentPresentation::userLabel($record)
                            )
                            ->searchable(['username', 'name', 'email'])
                            ->preload()
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                ? '作者不可在后台改挂，请通过下方链接查看会员资料。'
                                : '选择发帖会员。')
                            ->columnSpanFull(),
                        TextEntry::make('author_jump')
                            ->label('查看作者')
                            ->state(function (?Post $record): string {
                                if (! $record?->user) {
                                    return '—';
                                }

                                return ContentPresentation::userLabel($record->user);
                            })
                            ->url(fn (?Post $record): ?string => ContentPresentation::userUrl($record?->user))
                            ->visible(fn (string $operation, ?Post $record): bool => $operation === 'edit' && (bool) $record?->user)
                            ->columnSpanFull(),
                        Textarea::make('content')
                            ->label('正文')
                            ->rows(8)
                            ->columnSpanFull()
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('正文由用户发布，后台仅可查看，不可修改；请用下架/删除治理。'),
                        Select::make('status')
                            ->label('状态')
                            ->options(PostStatus::options())
                            ->required()
                            ->native(false)
                            ->disabled(fn (): bool => ! (
                                (auth('admin')->user()?->canDo(Permissions::POSTS_HIDE) ?? false)
                                || (auth('admin')->user()?->canDo(Permissions::POSTS_UPDATE) ?? false)
                            ))
                            ->helperText('下架：C 端不可见；删除：软删除态，谨慎使用。'),
                        TextEntry::make('type_display')
                            ->label('帖子类型')
                            ->state(fn (?Post $record): string => ContentPresentation::postType($record?->type)
                                ?: ContentPresentation::postType(PostType::Original))
                            ->badge()
                            ->visibleOn('edit'),
                        Select::make('type')
                            ->label('帖子类型')
                            ->options(PostType::options())
                            ->required()
                            ->default(PostType::Original->value)
                            ->native(false)
                            ->visibleOn('create')
                            ->helperText('创建后类型与转发关系不可改，避免破坏引用链。'),
                    ]),
                Section::make('转发 / 引用关系')
                    ->description('只读展示，避免后台误改链路。')
                    ->columns(2)
                    ->visibleOn('edit')
                    ->schema([
                        TextEntry::make('repost_of_display')
                            ->label('来源帖')
                            ->state(fn (?Post $record): string => $record?->repostOf
                                ? ContentPresentation::postSummary($record->repostOf, 80)
                                : '无（原创帖）')
                            ->url(fn (?Post $record): ?string => ContentPresentation::postUrl($record?->repostOf))
                            ->placeholder('无'),
                        TextEntry::make('root_post_display')
                            ->label('根帖')
                            ->state(fn (?Post $record): string => $record?->rootPost
                                ? ContentPresentation::postSummary($record->rootPost, 80)
                                : '当前帖即为根帖')
                            ->url(fn (?Post $record): ?string => ContentPresentation::postUrl($record?->rootPost)),
                    ]),
                Section::make('互动数据（系统维护）')
                    ->description('由点赞/评论/转发行为累计，后台不可手改，避免与真实数据不一致。')
                    ->columns(3)
                    ->visibleOn('edit')
                    ->schema([
                        TextInput::make('likes_count')
                            ->label('点赞数')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('comments_count')
                            ->label('评论数')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('reposts_count')
                            ->label('转发数')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),
                        TextEntry::make('created_at_display')
                            ->label('发布时间')
                            ->state(fn (?Post $record): string => $record?->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s') ?? '—'),
                        TextEntry::make('updated_at_display')
                            ->label('最近更新')
                            ->state(fn (?Post $record): string => $record?->updated_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s') ?? '—'),
                        TextEntry::make('topics_list')
                            ->label('关联话题')
                            ->state(function (?Post $record): string {
                                if (! $record) {
                                    return '—';
                                }
                                $names = $record->topics->pluck('name')->map(
                                    fn (string $n): string => ContentPresentation::topicLabel($n)
                                );

                                return $names->isEmpty() ? '无关联话题' : $names->implode(' ');
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
