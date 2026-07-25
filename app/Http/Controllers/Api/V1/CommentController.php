<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateComment;
use App\Enums\Content\CommentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request, int $id)
    {
        $post = Post::query()->published()->findOrFail($id);
        $parentId = $request->input('parent_id');

        $query = Comment::query()
            ->published()
            ->where('post_id', $post->id)
            ->with('user')
            ->orderBy('id');

        if ($parentId) {
            $query->where('parent_id', (int) $parentId);
        } else {
            $query->whereNull('parent_id');
        }

        return CommentResource::collection($query->paginate(20));
    }

    public function store(Request $request, int $id, CreateComment $action)
    {
        $post = Post::query()->published()->findOrFail($id);
        $data = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ]);

        $comment = $action->handle($request->user(), $post, $data['content'], $data['parent_id'] ?? null);

        return response()->json(['data' => new CommentResource($comment)], 201);
    }

    public function destroy(Request $request, int $id)
    {
        $comment = Comment::query()->findOrFail($id);
        if ($comment->user_id !== $request->user()->id) {
            abort(403);
        }
        $comment->update(['status' => CommentStatus::Hidden]);

        return response()->json(['data' => null, 'message' => '已删除']);
    }
}
