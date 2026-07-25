<?php

namespace App\Support\Admin;

use App\Enums\Content\CommentStatus;
use App\Enums\Content\PostStatus;
use App\Enums\Content\PostType;
use App\Filament\Resources\Comments\CommentResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use BackedEnum;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * 后台内容展示：避免裸 ID / 技术字段，统一可读摘要与链接。
 * 链接一律走 Filament Resource::getUrl，适配后台挂在域名根路径（无 /admin 前缀）。
 */
final class ContentPresentation
{
    public static function userLabel(?User $user): string
    {
        if (! $user) {
            return '未知用户';
        }

        $handle = $user->username ? '@'.$user->username : null;
        $name = $user->name ?: null;

        if ($handle && $name && $name !== $user->username) {
            return "{$handle}（{$name}）";
        }

        return $handle ?: ($name ?: '用户 #'.$user->id);
    }

    public static function userUrl(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        return UserResource::getUrl('edit', ['record' => $user]);
    }

    public static function postSummary(?Post $post, int $limit = 48): string
    {
        if (! $post) {
            return '帖子已删除或不存在';
        }

        $typeEnum = $post->type instanceof PostType
            ? $post->type
            : PostType::tryFromMixed(self::asString($post->type));
        $typeBadge = $typeEnum?->badge() ?? '';

        $body = self::plainText($post->content, $limit);
        if ($body === '') {
            $body = $typeEnum === PostType::Repost ? '纯转发（无附加文案）' : '（无正文）';
        }

        return $typeBadge.$body;
    }

    public static function postUrl(?Post $post): ?string
    {
        if (! $post) {
            return null;
        }

        return PostResource::getUrl('edit', ['record' => $post]);
    }

    public static function commentSummary(?Comment $comment, int $limit = 48): string
    {
        if (! $comment) {
            return '—';
        }

        return self::plainText($comment->content, $limit) ?: '（空评论）';
    }

    public static function commentUrl(?Comment $comment): ?string
    {
        if (! $comment) {
            return null;
        }

        return CommentResource::getUrl('edit', ['record' => $comment]);
    }

    public static function topicLabel(string $name): string
    {
        return '#'.$name.'#';
    }

    public static function statusPost(mixed $status): string
    {
        $enum = $status instanceof PostStatus
            ? $status
            : PostStatus::tryFromMixed(self::asString($status));

        return $enum?->label() ?? (self::asString($status) ?: '—');
    }

    public static function statusComment(mixed $status): string
    {
        $enum = $status instanceof CommentStatus
            ? $status
            : CommentStatus::tryFromMixed(self::asString($status));

        return $enum?->label() ?? (self::asString($status) ?: '—');
    }

    public static function postType(mixed $type): string
    {
        $enum = $type instanceof PostType
            ? $type
            : PostType::tryFromMixed(self::asString($type));

        return $enum?->label() ?? (self::asString($type) ?: '—');
    }

    public static function statusColor(mixed $status): string
    {
        if ($status instanceof PostStatus || $status instanceof CommentStatus) {
            return $status->color();
        }

        return PostStatus::tryFromMixed(self::asString($status))?->color()
            ?? CommentStatus::tryFromMixed(self::asString($status))?->color()
            ?? 'gray';
    }

    public static function plainText(?string $text, int $limit = 48): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text) ?? '');

        return $limit > 0 ? Str::limit($text, $limit) : $text;
    }

    public static function asString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        return (string) $value;
    }
}
