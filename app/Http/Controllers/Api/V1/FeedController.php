<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    public function home(Request $request)
    {
        $user = $request->user();
        // 关注流仅展示关注对象，不包含自己的帖
        $followeeIds = $user->followings()->pluck('users.id')->all();
        $perPage = min((int) $request->input('per_page', 20), 50);
        $cursor = $request->input('cursor');

        // 按发送时间正序：最早的帖子在前；cursor 取上一页最大 id，下页 id >
        $query = Post::query()
            ->published()
            ->when(
                $followeeIds === [],
                fn ($q) => $q->whereRaw('0 = 1'),
                fn ($q) => $q->whereIn('user_id', $followeeIds),
            )
            ->with(['user', 'images', 'topics', 'repostOf.user', 'repostOf.images'])
            ->orderBy('id');

        if ($cursor) {
            $query->where('id', '>', (int) $cursor);
        }

        $items = $query->limit($perPage + 1)->get();
        $hasMore = $items->count() > $perPage;
        $items = $items->take($perPage);
        $next = $hasMore ? $items->last()?->id : null;

        return response()->json([
            'data' => PostResource::collection($items),
            'meta' => [
                'next_cursor' => $next,
                'per_page' => $perPage,
                'has_more' => $hasMore,
            ],
        ]);
    }

    /**
     * 探索流：全站 published 按发送时间正序（最早在前）；cursor 分页。
     * 登录用户排除自己的帖。
     */
    public function explore(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 20), 50);
        $cursor = $request->input('cursor');

        $query = Post::query()
            ->published()
            ->when(
                $request->user(),
                fn ($q) => $q->where('user_id', '!=', $request->user()->id),
            )
            ->with(['user', 'images', 'topics', 'repostOf.user', 'repostOf.images'])
            ->orderBy('id');

        if ($cursor !== null && $cursor !== '') {
            // 兼容旧热度 cursor：{score}_{id}，取 id 部分
            $cursorId = str_contains((string) $cursor, '_')
                ? (int) explode('_', (string) $cursor, 2)[1]
                : (int) $cursor;
            if ($cursorId > 0) {
                $query->where('id', '>', $cursorId);
            }
        }

        $items = $query->limit($perPage + 1)->get();
        $hasMore = $items->count() > $perPage;
        $items = $items->take($perPage);
        $next = $hasMore ? $items->last()?->id : null;

        return response()->json([
            'data' => PostResource::collection($items),
            'meta' => [
                'next_cursor' => $next,
                'per_page' => $perPage,
                'has_more' => $hasMore,
                'sort' => 'time_asc',
            ],
        ]);
    }
}
