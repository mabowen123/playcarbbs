<?php

namespace App\Enums\Content;

use App\Enums\Concerns\HasEnumExtras;

/**
 * 帖子类型 posts.type
 */
enum PostType: string
{
    use HasEnumExtras;

    case Original = 'original';
    case Repost = 'repost';
    case Quote = 'quote';

    public function label(): string
    {
        return match ($this) {
            self::Original => '原创',
            self::Repost => '转发',
            self::Quote => '引用',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Original => '',
            self::Repost => '【转发】',
            self::Quote => '【引用】',
        };
    }

    public function requiresSource(): bool
    {
        return $this === self::Repost || $this === self::Quote;
    }
}
