<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\CommunityHealthStats;
use App\Filament\Widgets\HotTopicsTable;
use App\Filament\Widgets\ModerationQueueTable;
use App\Filament\Widgets\PostsActivityChart;
use App\Filament\Widgets\RecentMembersTable;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $title = '运营数据大盘';

    protected static ?string $navigationLabel = '数据大盘';

    /**
     * 统一 2 列网格，避免半行缺一块。
     *
     * @return int | array<string, ?int>
     */
    public function getColumns(): int | array
    {
        return [
            'default' => 1,
            'lg' => 2,
        ];
    }

    /**
     * @return array<class-string<\Filament\Widgets\Widget>|\Filament\Widgets\WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        return [
            CommunityHealthStats::class,
            PostsActivityChart::class,
            HotTopicsTable::class,
            ModerationQueueTable::class,
            RecentMembersTable::class,
        ];
    }
}
