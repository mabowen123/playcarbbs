<?php

namespace App\Enums\Media;

use App\Enums\Concerns\HasEnumExtras;

/**
 * 七牛直传 / 限流用的上传种类。
 */
enum UploadKind: string
{
    use HasEnumExtras;

    case Image = 'image';
    case Video = 'video';
    case Avatar = 'avatar';
    case Cover = 'cover';

    public function label(): string
    {
        return match ($this) {
            self::Image => '图片',
            self::Video => '视频',
            self::Avatar => '头像',
            self::Cover => '封面',
        };
    }

    public function isVideo(): bool
    {
        return $this === self::Video;
    }
}
