<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Enums\Content\PostStatus;
use App\Enums\Content\PostType;
use App\Models\Post;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('content')
                    ->label('正文摘要')
                    ->formatStateUsing(fn (?string $state, Post $record): string => ContentPresentation::postSummary($record, 56))
                    ->wrap()
                    ->searchable()
                    ->description(fn (Post $record): string => ContentPresentation::postType($record->type)
                        .' · '.ContentPresentation::statusPost($record->status)),
                TextColumn::make('user.username')
                    ->label('作者')
                    ->formatStateUsing(fn ($state, Post $record): string => ContentPresentation::userLabel($record->user))
                    ->url(fn (Post $record): ?string => ContentPresentation::userUrl($record->user))
                    ->color('primary')
                    ->searchable(query: function ($query, string $search): void {
                        $query->whereHas('user', function ($q) use ($search): void {
                            $q->where('username', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                    }),
                TextColumn::make('topics.name')
                    ->label('话题')
                    ->badge()
                    ->separator(' ')
                    ->formatStateUsing(fn (?string $state): string => $state ? ContentPresentation::topicLabel($state) : '')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('状态')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => ContentPresentation::statusPost($state))
                    ->color(fn ($state): string => ContentPresentation::statusColor($state)),
                TextColumn::make('likes_count')->label('赞')->numeric()->sortable()->toggleable(),
                TextColumn::make('comments_count')->label('评')->numeric()->sortable()->toggleable(),
                TextColumn::make('reposts_count')->label('转')->numeric()->sortable()->toggleable(),
                TextColumn::make('created_at')->label('发布时间')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('状态')
                    ->options(PostStatus::options()),
                SelectFilter::make('type')
                    ->label('类型')
                    ->options(PostType::options()),
            ])
            ->recordActions([
                EditAction::make()->label('详情'),
                Action::make('hide')
                    ->label('下架')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Post $record) => $record->status === PostStatus::Published
                        && (auth('admin')->user()?->canDo(Permissions::POSTS_HIDE) ?? false))
                    ->action(fn (Post $record) => $record->update(['status' => PostStatus::Hidden])),
                Action::make('publish')
                    ->label('恢复发布')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Post $record) => $record->status === PostStatus::Hidden
                        && (auth('admin')->user()?->canDo(Permissions::POSTS_HIDE) ?? false))
                    ->action(fn (Post $record) => $record->update(['status' => PostStatus::Published])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('批量删除')
                        ->visible(fn () => auth('admin')->user()?->canDo(Permissions::POSTS_DELETE) ?? false),
                ]),
            ]);
    }
}
