<?php

namespace App\Enums\Content;

use App\Enums\Concerns\HasEnumExtras;

/**
 * 帖子状态 posts.status
 */
enum PostStatus: string
{
    use HasEnumExtras;

    case Published = 'published';
    case Hidden = 'hidden';
    case Deleted = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::Published => '已发布',
            self::Hidden => '已下架',
            self::Deleted => '已删除',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Published => 'success',
            self::Hidden => 'warning',
            self::Deleted => 'danger',
        };
    }

    /** 前台可见（公开流/详情对访客）。 */
    public function isPubliclyVisible(): bool
    {
        return $this === self::Published;
    }

    /**
     * 运营侧「需关注」状态。
     *
     * @return list<self>
     */
    public static function moderationQueue(): array
    {
        return [self::Hidden, self::Deleted];
    }

    /**
     * @return list<string>
     */
    public static function moderationQueueValues(): array
    {
        return array_map(static fn (self $s) => $s->value, self::moderationQueue());
    }
}
