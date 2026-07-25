<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ToggleLike;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function likePost(Request $request, int $id, ToggleLike $action)
    {
        $post = Post::query()->published()->findOrFail($id);
        $action->like($request->user(), $post);

        return response()->json(['data' => ['liked' => true], 'message' => '已点赞']);
    }

    public function unlikePost(Request $request, int $id, ToggleLike $action)
    {
        $post = Post::query()->findOrFail($id);
        $action->unlike($request->user(), $post);

        return response()->json(['data' => ['liked' => false]]);
    }

    public function likeComment(Request $request, int $id, ToggleLike $action)
    {
        $comment = Comment::query()->published()->findOrFail($id);
        $action->like($request->user(), $comment);

        return response()->json(['data' => ['liked' => true]]);
    }

    public function unlikeComment(Request $request, int $id, ToggleLike $action)
    {
        $comment = Comment::query()->findOrFail($id);
        $action->unlike($request->user(), $comment);

        return response()->json(['data' => ['liked' => false]]);
    }
}
