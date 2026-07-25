<?php

namespace App\Filament\Resources\Comments\Tables;

use App\Enums\Content\CommentStatus;
use App\Models\Comment;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CommentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('content')
                    ->label('评论内容')
                    ->formatStateUsing(fn (?string $state, Comment $record): string => ContentPresentation::commentSummary($record, 56))
                    ->wrap()
                    ->searchable()
                    ->description(fn (Comment $record): string => ((int) $record->depth) === 0
                        ? '顶层评论'
                        : '第 '.$record->depth.' 层回复'),
                TextColumn::make('user.username')
                    ->label('用户')
                    ->formatStateUsing(fn ($state, Comment $record): string => ContentPresentation::userLabel($record->user))
                    ->url(fn (Comment $record): ?string => ContentPresentation::userUrl($record->user))
                    ->color('primary')
                    ->searchable(query: function ($query, string $search): void {
                        $query->whereHas('user', function ($q) use ($search): void {
                            $q->where('username', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                    }),
                TextColumn::make('post.content')
                    ->label('所属帖子')
                    ->formatStateUsing(fn ($state, Comment $record): string => ContentPresentation::postSummary($record->post, 40))
                    ->url(fn (Comment $record): ?string => ContentPresentation::postUrl($record->post))
                    ->color('primary')
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('parent.content')
                    ->label('回复对象')
                    ->formatStateUsing(function ($state, Comment $record): string {
                        if (! $record->parent_id) {
                            return '—';
                        }

                        return ContentPresentation::userLabel($record->parent?->user)
                            .'：'.ContentPresentation::commentSummary($record->parent, 28);
                    })
                    ->url(fn (Comment $record): ?string => ContentPresentation::commentUrl($record->parent))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('状态')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => ContentPresentation::statusComment($state))
                    ->color(fn ($state): string => ContentPresentation::statusColor($state)),
                TextColumn::make('likes_count')->label('赞')->numeric()->sortable()->toggleable(),
                TextColumn::make('replies_count')->label('回复')->numeric()->sortable()->toggleable(),
                TextColumn::make('created_at')->label('时间')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('状态')
                    ->options(CommentStatus::options()),
            ])
            ->recordActions([
                EditAction::make()->label('详情'),
                Action::make('hide')
                    ->label('隐藏')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Comment $record) => $record->status === CommentStatus::Published
                        && (auth('admin')->user()?->canDo(Permissions::COMMENTS_HIDE) ?? false))
                    ->action(fn (Comment $record) => $record->update(['status' => CommentStatus::Hidden])),
                Action::make('publish')
                    ->label('恢复')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Comment $record) => $record->status === CommentStatus::Hidden
                        && (auth('admin')->user()?->canDo(Permissions::COMMENTS_HIDE) ?? false))
                    ->action(fn (Comment $record) => $record->update(['status' => CommentStatus::Published])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('批量删除')
                        ->visible(fn () => auth('admin')->user()?->canDo(Permissions::COMMENTS_DELETE) ?? false),
                ]),
            ]);
    }
}
