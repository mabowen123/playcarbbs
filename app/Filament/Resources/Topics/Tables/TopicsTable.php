<?php

namespace App\Filament\Resources\Topics\Tables;

use App\Models\Topic;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TopicsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('hot_score', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('话题')
                    ->formatStateUsing(fn (?string $state): string => ContentPresentation::topicLabel((string) $state))
                    ->searchable()
                    ->description(fn (Topic $record): string => $record->is_blocked ? '已拉黑 · 不进热搜' : '正常曝光'),
                TextColumn::make('posts_count')->label('关联帖数')->numeric()->sortable(),
                TextColumn::make('hot_score')->label('热度')->numeric()->sortable()->badge()->color('danger'),
                IconColumn::make('is_blocked')->label('拉黑')->boolean(),
                TextColumn::make('created_at')
                    ->label('创建时间')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_blocked')->label('拉黑状态'),
            ])
            ->recordActions([
                EditAction::make()->label('详情'),
                Action::make('block')
                    ->label('拉黑')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Topic $record) => ! $record->is_blocked
                        && (auth('admin')->user()?->canDo(Permissions::TOPICS_BLOCK) ?? false))
                    ->action(fn (Topic $record) => $record->update(['is_blocked' => true])),
                Action::make('unblock')
                    ->label('取消拉黑')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Topic $record) => (bool) $record->is_blocked
                        && (auth('admin')->user()?->canDo(Permissions::TOPICS_BLOCK) ?? false))
                    ->action(fn (Topic $record) => $record->update(['is_blocked' => false])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('批量删除')
                        ->visible(fn () => auth('admin')->user()?->canDo(Permissions::TOPICS_UPDATE) ?? false),
                ]),
            ]);
    }
}
