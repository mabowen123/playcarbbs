<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Http\Resources\TopicResource;
use App\Models\Topic;
use Illuminate\Http\Request;

class TopicController extends Controller
{
    public function hot()
    {
        $topics = Topic::query()
            ->where('is_blocked', false)
            ->where('hot_score', '>', 0)
            ->orderByDesc('hot_score')
            ->limit(20)
            ->get();

        if ($topics->isEmpty()) {
            $topics = Topic::query()->where('is_blocked', false)->orderByDesc('posts_count')->limit(20)->get();
        }

        return response()->json(['data' => TopicResource::collection($topics)]);
    }

    public function show(string $slug)
    {
        $topic = Topic::findPublicByRouteKey($slug);
        abort_if($topic === null, 404);

        return response()->json(['data' => new TopicResource($topic)]);
    }

    public function posts(string $slug)
    {
        $topic = Topic::findPublicByRouteKey($slug);
        abort_if($topic === null, 404);

        $posts = $topic->posts()
            ->published()
            ->with(['user', 'images', 'topics', 'repostOf.user', 'repostOf.images'])
            ->orderBy('posts.id')
            ->paginate(20);

        return PostResource::collection($posts);
    }
}
