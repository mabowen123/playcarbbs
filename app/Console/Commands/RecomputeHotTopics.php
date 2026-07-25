<?php

namespace App\Console\Commands;

use App\Enums\Content\PostStatus;
use App\Models\Topic;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecomputeHotTopics extends Command
{
    protected $signature = 'topics:recompute-hot';

    protected $description = '按近 24 小时帖量重算话题热搜分';

    public function handle(): int
    {
        Topic::query()->update(['hot_score' => 0]);

        $rows = DB::table('post_topic')
            ->join('posts', 'posts.id', '=', 'post_topic.post_id')
            ->join('topics', 'topics.id', '=', 'post_topic.topic_id')
            ->where('posts.status', PostStatus::Published)
            ->where('posts.created_at', '>=', now()->subDay())
            ->where('topics.is_blocked', false)
            ->groupBy('post_topic.topic_id')
            ->selectRaw('post_topic.topic_id, COUNT(*) as c')
            ->get();

        foreach ($rows as $row) {
            Topic::query()->where('id', $row->topic_id)->update(['hot_score' => $row->c]);
        }

        $this->info('hot topics recomputed: '.$rows->count());

        return self::SUCCESS;
    }
}
