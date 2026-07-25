<?php

namespace App\Services\Qiniu;

use App\Enums\Media\UploadKind;
use Illuminate\Support\Str;
use Qiniu\Auth;
use RuntimeException;

class QiniuMediaService
{
    public function enabled(): bool
    {
        return filled(config('services.qiniu.access_key'))
            && filled(config('services.qiniu.secret_key'))
            && filled(config('services.qiniu.bucket'))
            && filled(config('services.qiniu.domain'));
    }

    public function domain(): string
    {
        return rtrim((string) config('services.qiniu.domain'), '/');
    }

    public function uploadHost(): string
    {
        // 华东 z0 默认上传域名；其它区域可按需扩展
        return match (config('services.qiniu.region', 'z0')) {
            'z1' => 'https://upload-z1.qiniup.com',
            'z2' => 'https://upload-z2.qiniup.com',
            'na0' => 'https://upload-na0.qiniup.com',
            'as0' => 'https://upload-as0.qiniup.com',
            default => 'https://upload.qiniup.com',
        };
    }

    /**
     * @return array{token:string,key:string,upload_url:string,domain:string,public_url:string,expires_in:int}
     */
    public function issueUploadToken(int $userId, UploadKind|string $kind = UploadKind::Image, ?string $ext = null): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('七牛未配置完整');
        }

        $kindEnum = UploadKind::tryFromMixed($kind) ?? UploadKind::Image;
        $kind = $kindEnum->value;
        $ext = $this->normalizeExt($ext, $kind);
        $ttl = max(60, (int) config('services.qiniu.token_ttl', 600));
        $bucket = (string) config('services.qiniu.bucket');

        $prefix = match ($kind) {
            'avatar' => "avatars/{$userId}",
            'cover' => "covers/{$userId}",
            'video' => "videos/{$userId}/".date('Y/m'),
            default => "posts/{$userId}/".date('Y/m'),
        };
        $key = $prefix.'/'.Str::uuid()->toString().'.'.$ext;

        $fsizeLimit = $kindEnum->isVideo()
            ? (int) config('services.qiniu.video_max_bytes', 100 * 1024 * 1024)
            : (int) config('services.qiniu.image_max_bytes', 5 * 1024 * 1024);

        $mimeLimit = match ($kind) {
            'video' => 'video/mp4;video/quicktime;video/webm',
            default => 'image/jpeg;image/png;image/gif;image/webp',
        };

        $policy = [
            'scope' => $bucket.':'.$key,
            'deadline' => time() + $ttl,
            'insertOnly' => 1,
            'fsizeLimit' => $fsizeLimit,
            'mimeLimit' => $mimeLimit,
        ];

        $auth = new Auth(
            (string) config('services.qiniu.access_key'),
            (string) config('services.qiniu.secret_key')
        );
        $token = $auth->uploadToken($bucket, $key, $ttl, $policy, true);

        return [
            'token' => $token,
            'key' => $key,
            'upload_url' => $this->uploadHost(),
            'domain' => $this->domain(),
            'public_url' => $this->publicUrl($key),
            'expires_in' => $ttl,
            'fsize_limit' => $fsizeLimit,
            'mime_limit' => $mimeLimit,
        ];
    }

    public function publicUrl(string $keyOrUrl): string
    {
        if (str_starts_with($keyOrUrl, 'http://') || str_starts_with($keyOrUrl, 'https://')) {
            return $keyOrUrl;
        }

        return $this->domain().'/'.ltrim($keyOrUrl, '/');
    }

    /**
     * 校验客户端回传的 key 或完整 URL 是否属于本用户可写前缀与本 CDN 域名。
     */
    public function assertOwnedMedia(int $userId, string $keyOrUrl, UploadKind|string $kind = UploadKind::Image): string
    {
        $kind = (UploadKind::tryFromMixed($kind) ?? UploadKind::Image)->value;
        $key = $this->extractKey($keyOrUrl);
        $allowedPrefixes = match ($kind) {
            'avatar' => ["avatars/{$userId}/"],
            'cover' => ["covers/{$userId}/"],
            'video' => ["videos/{$userId}/"],
            default => ["posts/{$userId}/"],
        };

        $ok = false;
        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($key, $prefix)) {
                $ok = true;
                break;
            }
        }

        if (! $ok) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'media' => '媒体路径非法或不属于当前用户',
            ]);
        }

        return $key;
    }

    public function extractKey(string $keyOrUrl): string
    {
        if (str_starts_with($keyOrUrl, 'http://') || str_starts_with($keyOrUrl, 'https://')) {
            $domain = $this->domain();
            $parts = parse_url($keyOrUrl);
            $host = ($parts['scheme'] ?? 'http').'://'.($parts['host'] ?? '');
            $path = ltrim($parts['path'] ?? '', '/');

            $allowedHosts = array_filter([
                parse_url($domain, PHP_URL_HOST),
            ]);
            $urlHost = $parts['host'] ?? '';
            if (! in_array($urlHost, $allowedHosts, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'media' => '媒体域名不在白名单内',
                ]);
            }

            return $path;
        }

        return ltrim($keyOrUrl, '/');
    }

    private function normalizeExt(?string $ext, string $kind): string
    {
        $ext = strtolower(ltrim((string) $ext, '.'));
        $image = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $video = ['mp4', 'mov', 'webm'];

        if ($kind === 'video') {
            return in_array($ext, $video, true) ? ($ext === 'jpeg' ? 'jpg' : $ext) : 'mp4';
        }

        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }

        return in_array($ext, $image, true) ? $ext : 'jpg';
    }
}
