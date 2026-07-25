<?php

namespace App\Actions;

use App\Enums\Content\PostStatus;
use App\Enums\Content\PostType;
use App\Enums\Media\MediaType;
use App\Enums\Notification\SocialActivityType;
use App\Models\Post;
use App\Models\User;
use App\Notifications\SocialActivityNotification;
use App\Services\Qiniu\QiniuMediaService;
use App\Support\ContentParser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatePost
{
    public function __construct(
        private ContentParser $parser,
        private QiniuMediaService $qiniu,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $images
     * @param  array<int, string>  $imageKeys  七牛 key 或 CDN URL（图片）
     * @param  array<int, string>  $videoKeys  七牛 key 或 CDN URL（视频）
     */
    public function handle(User $user, array $data, array $images = [], array $imageKeys = [], array $videoKeys = []): Post
    {
        $type = PostType::tryFromMixed($data['type'] ?? null) ?? PostType::Original;
        $content = $data['content'] ?? null;

        if ($type === PostType::Original && blank($content) && $images === [] && $imageKeys === [] && $videoKeys === []) {
            throw ValidationException::withMessages(['content' => '正文、图片或视频至少填一项']);
        }

        if ($type === PostType::Quote && blank($content)) {
            throw ValidationException::withMessages(['content' => '引用转发必须填写内容']);
        }

        return DB::transaction(function () use ($user, $data, $images, $imageKeys, $videoKeys, $type, $content) {
            $repostOfId = $data['repost_of_id'] ?? null;
            $rootId = null;
            $source = null;

            if ($type->requiresSource()) {
                $source = Post::query()->published()->findOrFail($repostOfId);
                $rootId = $source->root_post_id ?: $source->id;

                if ($type === PostType::Repost) {
                    $exists = Post::query()
                        ->where('user_id', $user->id)
                        ->where('type', PostType::Repost)
                        ->where('repost_of_id', $source->id)
                        ->first();
                    if ($exists) {
                        return $exists->load(['user', 'images', 'topics', 'repostOf.user', 'repostOf.images']);
                    }
                    $content = null;
                }
            }

            $post = Post::query()->create([
                'user_id' => $user->id,
                'content' => $content,
                'status' => PostStatus::Published,
                'type' => $type,
                'repost_of_id' => $repostOfId,
                'root_post_id' => $rootId,
            ]);

            $sort = 0;
            foreach (array_values($images) as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }
                $path = $file->store('posts/'.$post->id, 'public');
                $post->images()->create(['path' => $path, 'sort' => $sort++, 'media_type' => MediaType::Image]);
            }

            foreach (array_values($imageKeys) as $keyOrUrl) {
                if (! is_string($keyOrUrl) || $keyOrUrl === '') {
                    continue;
                }
                if ($this->qiniu->enabled() && ! str_starts_with($keyOrUrl, 'http://') && ! str_starts_with($keyOrUrl, 'https://')) {
                    $key = $this->qiniu->assertOwnedMedia($user->id, $keyOrUrl, 'image');
                    $post->images()->create(['path' => $key, 'sort' => $sort++, 'media_type' => MediaType::Image]);
                } else {
                    // 完整 URL 或未配置七牛：直接存（演示/开发）
                    $post->images()->create(['path' => $keyOrUrl, 'sort' => $sort++, 'media_type' => MediaType::Image]);
                }
            }

            foreach (array_values($videoKeys) as $keyOrUrl) {
                if (! is_string($keyOrUrl) || $keyOrUrl === '') {
                    continue;
                }
                if ($this->qiniu->enabled() && ! str_starts_with($keyOrUrl, 'http://') && ! str_starts_with($keyOrUrl, 'https://')) {
                    $key = $this->qiniu->assertOwnedMedia($user->id, $keyOrUrl, 'video');
                    $post->images()->create(['path' => $key, 'sort' => $sort++, 'media_type' => MediaType::Video]);
                } else {
                    $post->images()->create(['path' => $keyOrUrl, 'sort' => $sort++, 'media_type' => MediaType::Video]);
                }
            }

            $parsed = $this->parser->parse($content);
            if ($parsed['topics'] !== []) {
                $ids = collect($parsed['topics'])->pluck('id')->all();
                $post->topics()->syncWithoutDetaching($ids);
                \App\Models\Topic::query()->whereIn('id', $ids)->increment('posts_count');
            }

            if ($source) {
                $source->increment('reposts_count');
                if ($source->user_id !== $user->id) {
                    $source->user->notify(new SocialActivityNotification(SocialActivityType::Reposted, [
                        'actor_id' => $user->id,
                        'actor_username' => $user->username,
                        'actor_avatar_url' => $user->avatarUrl(),
                        'entity_type' => 'post',
                        'entity_id' => $post->id,
                        'message' => $user->username.' 转发了你的帖子',
                    ]));
                }
            }

            foreach ($parsed['mentions'] as $mention) {
                if ($mention->id === $user->id) {
                    continue;
                }
                $mention->notify(new SocialActivityNotification(SocialActivityType::Mentioned, [
                    'actor_id' => $user->id,
                    'actor_username' => $user->username,
                        'actor_avatar_url' => $user->avatarUrl(),
                    'entity_type' => 'post',
                    'entity_id' => $post->id,
                    'message' => $user->username.' 在帖子中提到了你',
                ]));
            }

            return $post->fresh()->load(['user', 'images', 'topics', 'repostOf.user', 'repostOf.images']);
        });
    }
}
