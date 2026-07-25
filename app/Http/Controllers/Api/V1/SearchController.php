<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Http\Resources\TopicResource;
use App\Http\Resources\UserSummaryResource;
use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:100'],
            'type' => ['nullable', 'in:all,users,posts,topics'],
        ]);
        $q = $data['q'];
        $type = $data['type'] ?? 'all';
        $result = [];

        if (in_array($type, ['all', 'users'], true)) {
            $users = $this->searchUsers($q);
            $result['users'] = UserSummaryResource::collection($users);
        }
        if (in_array($type, ['all', 'posts'], true)) {
            $posts = $this->searchPosts($q);
            $result['posts'] = PostResource::collection($posts);
        }
        if (in_array($type, ['all', 'topics'], true)) {
            $topics = $this->searchTopics($q);
            $result['topics'] = TopicResource::collection($topics);
        }

        return response()->json(['data' => $result]);
    }

    private function searchUsers(string $q)
    {
        try {
            return User::query()
                ->where('is_active', true)
                ->whereRaw('MATCH(username, name) AGAINST (? IN BOOLEAN MODE)', [$q.'*'])
                ->limit(20)
                ->get();
        } catch (\Throwable) {
            return User::query()
                ->where('is_active', true)
                ->where(function ($query) use ($q) {
                    $query->where('username', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%");
                })
                ->limit(20)
                ->get();
        }
    }

    private function searchPosts(string $q)
    {
        try {
            return Post::query()
                ->published()
                ->whereRaw('MATCH(content) AGAINST (? IN BOOLEAN MODE)', [$q.'*'])
                ->with(['user', 'images', 'topics'])
                ->orderBy('id')
                ->limit(20)
                ->get();
        } catch (\Throwable) {
            return Post::query()
                ->published()
                ->where('content', 'like', "%{$q}%")
                ->with(['user', 'images', 'topics'])
                ->orderBy('id')
                ->limit(20)
                ->get();
        }
    }

    private function searchTopics(string $q)
    {
        try {
            return Topic::query()
                ->where('is_blocked', false)
                ->whereRaw('MATCH(name) AGAINST (? IN BOOLEAN MODE)', [$q.'*'])
                ->limit(20)
                ->get();
        } catch (\Throwable) {
            return Topic::query()
                ->where('is_blocked', false)
                ->where('name', 'like', "%{$q}%")
                ->limit(20)
                ->get();
        }
    }
}
