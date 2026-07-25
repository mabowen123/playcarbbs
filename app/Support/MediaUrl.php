<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class MediaUrl
{
    public static function resolve(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $domain = rtrim((string) config('services.qiniu.domain'), '/');
        // 七牛 key 约定：posts/{uid}/... avatars/{uid}/... videos/{uid}/...
        if ($domain !== '' && preg_match('#^(posts|avatars|videos|covers)/#', $path) === 1) {
            return $domain.'/'.ltrim($path, '/');
        }

        return Storage::disk('public')->url($path);
    }
}
