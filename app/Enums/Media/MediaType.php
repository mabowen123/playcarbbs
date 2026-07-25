<?php

namespace App\Enums\Media;

use App\Enums\Concerns\HasEnumExtras;

/**
 * 帖子媒体类型 post_images.media_type
 */
enum MediaType: string
{
    use HasEnumExtras;

    case Image = 'image';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Image => '图片',
            self::Video => '视频',
        };
    }

    public function isVideo(): bool
    {
        return $this === self::Video;
    }
}
