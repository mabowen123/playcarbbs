<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreatePost;
use App\Enums\Content\PostStatus;
use App\Enums\Content\PostType;
use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function store(Request $request, CreatePost $action)
    {
        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:9'],
            'images.*' => ['image', 'max:5120'],
            'image_urls' => ['nullable', 'array', 'max:9'],
            'image_urls.*' => ['string', 'max:1000'],
            'video_urls' => ['nullable', 'array', 'max:1'],
            'video_urls.*' => ['string', 'max:1000'],
            'type' => ['nullable', 'in:'.PostType::ruleIn()],
            'repost_of_id' => ['nullable', 'integer', 'exists:posts,id'],
        ]);

        $files = $request->file('images', []) ?: [];
        $keys = $data['image_urls'] ?? [];
        $videoKeys = $data['video_urls'] ?? [];
        unset($data['image_urls'], $data['video_urls']);

        $post = $action->handle(
            $request->user(),
            $data,
            is_array($files) ? $files : [],
            is_array($keys) ? $keys : [],
            is_array($videoKeys) ? $videoKeys : []
        );

        return response()->json(['data' => new PostResource($post)], 201);
    }

    public function show(Request $request, int $id)
    {
        $post = Post::query()
            ->with(['user', 'images', 'topics', 'repostOf.user', 'repostOf.images'])
            ->findOrFail($id);

        $viewer = $request->user();

        if ($post->status !== PostStatus::Published && $viewer?->id !== $post->user_id) {
            abort(404);
        }

        return response()->json(['data' => new PostResource($post)]);
    }

    public function destroy(Request $request, int $id)
    {
        $post = Post::query()->findOrFail($id);
        if ($post->user_id !== $request->user()->id) {
            abort(403);
        }
        $post->update(['status' => PostStatus::Deleted]);

        return response()->json(['data' => null, 'message' => '已删除']);
    }

    public function repost(Request $request, int $id, CreatePost $action)
    {
        $post = $action->handle($request->user(), [
            'type' => PostType::Repost->value,
            'repost_of_id' => $id,
        ]);

        return response()->json(['data' => new PostResource($post)], 201);
    }

    public function quote(Request $request, int $id, CreatePost $action)
    {
        $data = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $post = $action->handle($request->user(), [
            'type' => PostType::Quote->value,
            'repost_of_id' => $id,
            'content' => $data['content'],
        ]);

        return response()->json(['data' => new PostResource($post)], 201);
    }
}
