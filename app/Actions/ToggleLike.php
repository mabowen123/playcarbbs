<?php

namespace App\Actions;

use App\Enums\Notification\SocialActivityType;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use App\Notifications\SocialActivityNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ToggleLike
{
    public function like(User $user, Model $likeable): void
    {
        if ($likeable instanceof Post || $likeable instanceof Comment) {
            $likeable->loadMissing('user');
            if ((int) ($likeable->user_id ?? 0) === (int) $user->id) {
                abort(422, '不能给自己点赞');
            }
        }

        DB::transaction(function () use ($user, $likeable) {
            $exists = Like::query()->where([
                'user_id' => $user->id,
                'likeable_type' => $likeable::class,
                'likeable_id' => $likeable->id,
            ])->exists();

            if ($exists) {
                return;
            }

            Like::query()->create([
                'user_id' => $user->id,
                'likeable_type' => $likeable::class,
                'likeable_id' => $likeable->id,
            ]);
            $likeable->increment('likes_count');

            if ($likeable instanceof Post || $likeable instanceof Comment) {
                $likeable->loadMissing('user');
            }
            $owner = ($likeable instanceof Post || $likeable instanceof Comment) ? $likeable->user : null;
            if ($owner && (int) $owner->id !== (int) $user->id) {
                $owner->notify(new SocialActivityNotification(SocialActivityType::Liked, [
                    'actor_id' => $user->id,
                    'actor_username' => $user->username,
                    'actor_avatar_url' => $user->avatarUrl(),
                    'entity_type' => $likeable instanceof Post ? 'post' : 'comment',
                    'entity_id' => $likeable->id,
                    'message' => $user->username.' 赞了你的'.($likeable instanceof Post ? '帖子' : '评论'),
                ]));
            }
        });
    }

    public function unlike(User $user, Model $likeable): void
    {
        DB::transaction(function () use ($user, $likeable) {
            $deleted = Like::query()->where([
                'user_id' => $user->id,
                'likeable_type' => $likeable::class,
                'likeable_id' => $likeable->id,
            ])->delete();

            if ($deleted) {
                $likeable->decrement('likes_count');
            }
        });
    }
}
