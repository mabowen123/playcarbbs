<?php

namespace App\Filament\Widgets;

use App\Enums\Content\PostStatus;
use App\Enums\Content\CommentStatus;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Message;
use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Filament\Resources\Comments\CommentResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Topics\TopicResource;
use App\Filament\Resources\Users\UserResource;
use Illuminate\Support\Facades\DB;

class CommunityHealthStats extends StatsOverviewWidget
{
    protected ?string $heading = '社区总览';

    protected ?string $description = '玩车论坛运营核心指标（实时）';

    protected int | string | array $columnSpan = 'full';

    /** 6 张卡：大屏 3 列两行对齐，避免最后一行空缺 */
    protected int | array | null $columns = [
        'default' => 1,
        'sm' => 2,
        'lg' => 3,
    ];

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $todayStart = now()->startOfDay();
        $yesterdayStart = now()->subDay()->startOfDay();
        $yesterdayEnd = now()->subDay()->endOfDay();

        $membersTotal = User::query()->count();
        $membersToday = User::query()->where('created_at', '>=', $todayStart)->count();
        $membersYesterday = User::query()
            ->whereBetween('created_at', [$yesterdayStart, $yesterdayEnd])
            ->count();
        $inactiveMembers = User::query()->where('is_active', false)->count();

        $postsPublished = Post::query()->where('status', PostStatus::Published)->count();
        $postsToday = Post::query()->where('created_at', '>=', $todayStart)->count();
        $postsYesterday = Post::query()
            ->whereBetween('created_at', [$yesterdayStart, $yesterdayEnd])
            ->count();
        $postsHidden = Post::query()->where('status', PostStatus::Hidden)->count();

        $commentsToday = Comment::query()->where('created_at', '>=', $todayStart)->count();
        $commentsTotal = Comment::query()->where('status', CommentStatus::Published)->count();
        $commentsHidden = Comment::query()->where('status', CommentStatus::Hidden)->count();

        $likesToday = Like::query()->where('created_at', '>=', $todayStart)->count();
        $likes7d = Like::query()->where('created_at', '>=', now()->subDays(6)->startOfDay())->count();
        $comments7d = Comment::query()->where('created_at', '>=', now()->subDays(6)->startOfDay())->count();
        $messagesToday = Message::query()->where('created_at', '>=', $todayStart)->count();
        $messages7d = Message::query()->where('created_at', '>=', now()->subDays(6)->startOfDay())->count();
        $topicsOpen = Topic::query()->where('is_blocked', false)->count();
        $topicsBlocked = Topic::query()->where('is_blocked', true)->count();

        $followsToday = DB::table('follows')
            ->where('created_at', '>=', $todayStart)
            ->count();

        $memberDelta = $this->deltaText($membersToday, $membersYesterday);
        $postDelta = $this->deltaText($postsToday, $postsYesterday);

        $sparkMembers = $this->dailyCounts(User::query(), 7);
        $sparkPosts = $this->dailyCounts(Post::query(), 7);
        $sparkComments = $this->dailyCounts(Comment::query(), 7);
        $sparkLikes = $this->dailyCounts(Like::query(), 7);

        return [
            Stat::make('会员总数', number_format($membersTotal))
                ->description("今日 +{$membersToday} · 较昨日 {$memberDelta} · 禁用 {$inactiveMembers}")
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->descriptionColor($membersToday >= $membersYesterday ? 'success' : 'warning')
                ->chart($sparkMembers)
                ->chartColor('primary')
                ->color('primary')
                ->icon(Heroicon::OutlinedUsers)
                ->url(UserResource::getUrl('index')),
            Stat::make('已发布帖子', number_format($postsPublished))
                ->description("今日 +{$postsToday} · 较昨日 {$postDelta} · 下架 {$postsHidden}")
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->descriptionColor($postsToday >= $postsYesterday ? 'success' : 'warning')
                ->chart($sparkPosts)
                ->chartColor('info')
                ->color('info')
                ->icon(Heroicon::OutlinedRectangleStack)
                ->url(PostResource::getUrl('index')),
            Stat::make('互动热度', number_format($likes7d + $comments7d))
                ->description("近7日赞评 · 今日赞 {$likesToday}/评 {$commentsToday} · 关注 +{$followsToday}")
                ->descriptionIcon(Heroicon::OutlinedFire)
                ->descriptionColor('danger')
                ->chart($sparkLikes)
                ->chartColor('danger')
                ->color('danger')
                ->icon(Heroicon::OutlinedHeart),
            Stat::make('话题 / 私信', number_format($topicsOpen))
                ->description("开放话题 {$topicsOpen} · 拉黑 {$topicsBlocked} · 今日私信 {$messagesToday} · 近7日 {$messages7d}")
                ->descriptionIcon(Heroicon::OutlinedHashtag)
                ->descriptionColor('warning')
                ->chart($sparkComments)
                ->chartColor('warning')
                ->color('warning')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->url(TopicResource::getUrl('index')),
            Stat::make('待治理内容', number_format($postsHidden + $commentsHidden + $topicsBlocked + $inactiveMembers))
                ->description("下架帖 {$postsHidden} · 隐藏评 {$commentsHidden} · 禁用用户 {$inactiveMembers}")
                ->descriptionIcon(Heroicon::OutlinedShieldExclamation)
                ->descriptionColor(($postsHidden + $commentsHidden) > 0 ? 'danger' : 'success')
                ->color(($postsHidden + $commentsHidden) > 0 ? 'danger' : 'success')
                ->icon(Heroicon::OutlinedFlag)
                ->url(PostResource::getUrl('index')),
            Stat::make('累计评论', number_format($commentsTotal))
                ->description('有效评论（published）')
                ->descriptionIcon(Heroicon::OutlinedChatBubbleBottomCenterText)
                ->color('gray')
                ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                ->url(CommentResource::getUrl('index')),
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @return array<int, float>
     */
    protected function dailyCounts($query, int $days): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $rows = (clone $query)
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $key = now()->subDays($i)->toDateString();
            $series[] = (float) ($rows[$key] ?? 0);
        }

        return $series;
    }

    protected function deltaText(int $today, int $yesterday): string
    {
        $diff = $today - $yesterday;
        if ($diff === 0) {
            return '持平';
        }

        return $diff > 0 ? "+{$diff}" : (string) $diff;
    }
}
