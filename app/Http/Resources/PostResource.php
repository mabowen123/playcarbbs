<?php

namespace App\Http\Resources;

use App\Enums\Content\PostType;
use App\Enums\Media\MediaType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Post */
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'content' => $this->content,
            'status' => $this->status instanceof \BackedEnum ? $this->status->value : $this->status,
            'type' => $this->type instanceof \BackedEnum ? $this->type->value : $this->type,
            'likes_count' => (int) ($this->likes_count ?? 0),
            'comments_count' => (int) ($this->comments_count ?? 0),
            'reposts_count' => (int) ($this->reposts_count ?? 0),
            'author' => new UserSummaryResource($this->whenLoaded('user')),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url,
                'sort' => $img->sort,
                'media_type' => $img->media_type instanceof \BackedEnum ? $img->media_type->value : ($img->media_type ?? MediaType::Image->value),
            ])->values()),
            'topics' => $this->whenLoaded('topics', fn () => $this->topics->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
            ])->values()),
            'repost_of' => $this->when(
                $this->relationLoaded('repostOf') && $this->repostOf,
                fn () => new PostResource($this->repostOf)
            ),
            'liked_by_me' => $this->when($viewer !== null, function () use ($viewer) {
                if (array_key_exists('liked_by_me', $this->resource->getAttributes())) {
                    return (bool) $this->liked_by_me;
                }

                return $this->likes()->where('user_id', $viewer->id)->exists();
            }),
            'reposted_by_me' => $this->when($viewer !== null, function () use ($viewer) {
                return $viewer->posts()
                    ->where('type', PostType::Repost)
                    ->where('repost_of_id', $this->id)
                    ->exists();
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
