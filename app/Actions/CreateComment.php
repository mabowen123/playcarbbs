<?php

namespace App\Actions;

use App\Enums\Content\CommentStatus;
use App\Enums\Content\PostStatus;
use App\Enums\Notification\SocialActivityType;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\SocialActivityNotification;
use App\Support\ContentParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateComment
{
    public function __construct(private ContentParser $parser) {}

    public function handle(User $user, Post $post, string $content, ?int $parentId = null): Comment
    {
        if ($post->status !== PostStatus::Published) {
            throw ValidationException::withMessages(['post' => '帖子不可评论']);
        }

        return DB::transaction(function () use ($user, $post, $content, $parentId) {
            $parent = null;
            $depth = 0;
            $rootId = null;

            if ($parentId) {
                $parent = Comment::query()->where('post_id', $post->id)->findOrFail($parentId);
                $depth = $parent->depth + 1;
                $rootId = $parent->root_id ?: $parent->id;
            }

            $comment = Comment::query()->create([
                'post_id' => $post->id,
                'user_id' => $user->id,
                'parent_id' => $parent?->id,
                'root_id' => $rootId,
                'path' => '',
                'depth' => $depth,
                'content' => $content,
                'status' => CommentStatus::Published,
                'likes_count' => 0,
                'replies_count' => 0,
            ]);

            $path = $parent ? rtrim($parent->path, '/').'/'.$comment->id : (string) $comment->id;
            if (! $rootId) {
                $rootId = $comment->id;
            }
            $comment->update(['path' => $path, 'root_id' => $rootId]);

            if ($parent) {
                $parent->increment('replies_count');
            }
            $post->increment('comments_count');

            $notifyUser = $parent?->user ?? $post->user;
            if ($notifyUser && $notifyUser->id !== $user->id) {
                $notifyUser->notify(new SocialActivityNotification($parent ? SocialActivityType::Replied : SocialActivityType::Commented, [
                    'actor_id' => $user->id,
                    'actor_username' => $user->username,
                    'actor_avatar_url' => $user->avatarUrl(),
                    'entity_type' => 'comment',
                    'entity_id' => $comment->id,
                    'post_id' => $post->id,
                    'message' => $parent
                        ? $user->username.' 回复了你的评论'
                        : $user->username.' 评论了你的帖子',
                ]));
            }

            $parsed = $this->parser->parse($content);
            foreach ($parsed['mentions'] as $mention) {
                if ($mention->id === $user->id) {
                    continue;
                }
                $mention->notify(new SocialActivityNotification(SocialActivityType::Mentioned, [
                    'actor_id' => $user->id,
                    'actor_username' => $user->username,
                    'actor_avatar_url' => $user->avatarUrl(),
                    'entity_type' => 'comment',
                    'entity_id' => $comment->id,
                    'post_id' => $post->id,
                    'message' => $user->username.' 在评论中提到了你',
                ]));
            }

            return $comment->load('user');
        });
    }
}
