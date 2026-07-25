<?php

namespace App\Enums\Content;

use App\Enums\Concerns\HasEnumExtras;

/**
 * 评论状态 comments.status
 */
enum CommentStatus: string
{
    use HasEnumExtras;

    case Published = 'published';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Published => '已发布',
            self::Hidden => '已隐藏',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Published => 'success',
            self::Hidden => 'warning',
        };
    }

    public function isPubliclyVisible(): bool
    {
        return $this === self::Published;
    }
}
