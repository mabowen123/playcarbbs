<?php

namespace App\Enums\Notification;

use App\Enums\Concerns\HasEnumExtras;

/**
 * 站内社交通知类型（SocialActivityNotification）。
 */
enum SocialActivityType: string
{
    use HasEnumExtras;

    case Liked = 'liked';
    case Reposted = 'reposted';
    case Mentioned = 'mentioned';
    case Replied = 'replied';
    case Commented = 'commented';
    case Followed = 'followed';

    public function label(): string
    {
        return match ($this) {
            self::Liked => '点赞',
            self::Reposted => '转发',
            self::Mentioned => '提及',
            self::Replied => '回复',
            self::Commented => '评论',
            self::Followed => '关注',
        };
    }
}
