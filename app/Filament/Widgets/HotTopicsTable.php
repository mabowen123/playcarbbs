<?php

namespace App\Filament\Widgets;

use App\Models\Topic;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class HotTopicsTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading('热搜话题 TOP')
            ->description('按热度分 / 帖量子排序，便于运营加推或拉黑')
            ->query(fn (): Builder => Topic::query()
                ->where('is_blocked', false)
                ->orderByDesc('hot_score')
                ->orderByDesc('posts_count')
                ->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('话题')
                    ->formatStateUsing(fn (string $state): string => '#'.$state.'#')
                    ->weight('bold')
                    ->searchable(false),
                TextColumn::make('hot_score')
                    ->label('热度')
                    ->sortable(false)
                    ->badge()
                    ->color('danger'),
                TextColumn::make('posts_count')
                    ->label('帖量')
                    ->sortable(false),
                IconColumn::make('is_blocked')
                    ->label('拉黑')
                    ->boolean(),
            ])
            ->recordUrl(fn (Topic $record): string => \App\Filament\Resources\Topics\TopicResource::getUrl('edit', ['record' => $record]));
    }
}
