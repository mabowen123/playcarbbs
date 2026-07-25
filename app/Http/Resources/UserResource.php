<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'username' => $this->username,
            'name' => $this->name,
            // 本人可见；登录/注册响应无 viewer 时也返回邮箱（公开资料接口不会命中 auth 路由）
            'email' => $this->when(
                ($viewer && (int) $viewer->id === (int) $this->id)
                    || $request->is('api/v1/auth/register', 'api/v1/auth/login'),
                $this->email
            ),
            'avatar_url' => $this->avatarUrl(),
            'cover_url' => $this->coverUrl(),
            'bio' => $this->bio,
            'gender' => $this->gender instanceof \BackedEnum ? $this->gender->value : $this->gender,
            'birthday' => $this->birthday?->format('Y-m-d'),
            'location' => $this->location,
            'is_active' => $this->is_active,
            'followers_count' => $this->whenCounted('followers'),
            'followings_count' => $this->whenCounted('followings'),
            'posts_count' => $this->whenCounted('posts'),
            'is_following' => $this->when(
                $viewer && $viewer->id !== $this->id,
                fn () => $viewer->followings()->where('followee_id', $this->id)->exists()
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
