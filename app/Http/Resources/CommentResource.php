<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Comment */
class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'post_id' => $this->post_id,
            'parent_id' => $this->parent_id,
            'root_id' => $this->root_id,
            'depth' => $this->depth,
            'content' => $this->content,
            'likes_count' => (int) ($this->likes_count ?? 0),
            'replies_count' => (int) ($this->replies_count ?? 0),
            'author' => new UserSummaryResource($this->whenLoaded('user')),
            'liked_by_me' => $this->when($viewer !== null, fn () => $this->likes()->where('user_id', $viewer->id)->exists()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
