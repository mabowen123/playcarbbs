<?php

namespace App\Filament\Widgets;

use App\Enums\Content\PostStatus;
use App\Enums\Content\CommentStatus;
use App\Models\Post;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ModerationQueueTable extends TableWidget
{
    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading('内容治理队列')
            ->description('最近下架/删除帖，优先复核')
            ->query(fn (): Builder => Post::query()
                ->with('user:id,name,username')
                ->whereIn('status', PostStatus::moderationQueueValues())
                ->latest('updated_at')
                ->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('user.username')
                    ->label('作者')
                    ->placeholder('—')
                    ->formatStateUsing(fn (?string $state, Post $record): string => $state
                        ? '@'.$state
                        : ($record->user?->name ?? '—')),
                TextColumn::make('content')
                    ->label('摘要')
                    ->limit(36)
                    ->wrap(),
                TextColumn::make('status')
                    ->label('状态')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => PostStatus::tryFromMixed($state)?->label() ?? (string) $state)
                    ->color(fn ($state): string => PostStatus::tryFromMixed($state)?->color() ?? 'gray'),
                TextColumn::make('updated_at')
                    ->label('更新')
                    ->since(),
            ])
            ->recordUrl(fn (Post $record): string => \App\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('暂无待治理帖子')
            ->emptyStateDescription('当前没有下架或删除状态的帖子。');
    }
}
