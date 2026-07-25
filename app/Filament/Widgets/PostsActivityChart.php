<?php

namespace App\Filament\Widgets;

use App\Models\Comment;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class PostsActivityChart extends ChartWidget
{
    protected ?string $heading = '近 14 日社区活跃';

    protected ?string $description = '发帖 / 评论 / 点赞 / 新注册（汽车论坛运营节奏）';

    protected ?string $maxHeight = '280px';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected string $color = 'primary';

    public ?string $filter = '14';

    protected function getFilters(): ?array
    {
        return [
            '7' => '近 7 日',
            '14' => '近 14 日',
            '30' => '近 30 日',
        ];
    }

    protected function getData(): array
    {
        $days = (int) ($this->filter ?: 14);
        $labels = [];
        $posts = [];
        $comments = [];
        $likes = [];
        $members = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $labels[] = $day->format('m-d');
            $start = $day->copy()->startOfDay();
            $end = $day->copy()->endOfDay();

            $posts[] = Post::query()->whereBetween('created_at', [$start, $end])->count();
            $comments[] = Comment::query()->whereBetween('created_at', [$start, $end])->count();
            $likes[] = Like::query()->whereBetween('created_at', [$start, $end])->count();
            $members[] = User::query()->whereBetween('created_at', [$start, $end])->count();
        }

        return [
            'datasets' => [
                [
                    'label' => '发帖',
                    'data' => $posts,
                    'borderColor' => '#f97316',
                    'backgroundColor' => 'rgba(249, 115, 22, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => '评论',
                    'data' => $comments,
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => '点赞',
                    'data' => $likes,
                    'borderColor' => '#ef4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.08)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
                [
                    'label' => '新会员',
                    'data' => $members,
                    'borderColor' => '#22c55e',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.08)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
