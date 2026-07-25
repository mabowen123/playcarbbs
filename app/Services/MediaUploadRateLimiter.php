<?php

namespace App\Services;

use App\Enums\Media\UploadKind;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * 媒体上传凭证签发频率限制（按用户 + IP；区分 image/video/avatar）。
 */
class MediaUploadRateLimiter
{
    /** 同一用户每分钟上限（签发 token 次数） */
    public const PER_USER_PER_MINUTE = 20;

    /** 同一用户每小时上限 */
    public const PER_USER_HOURLY = 120;

    /** 同一 IP 每分钟上限 */
    public const PER_IP_PER_MINUTE = 40;

    /** 同一 IP 每小时上限 */
    public const PER_IP_HOURLY = 240;

    /** 视频更严：同用户每分钟 */
    public const VIDEO_PER_USER_PER_MINUTE = 6;

    /** 视频：同用户每小时 */
    public const VIDEO_PER_USER_HOURLY = 30;

    /**
     * 签发前校验；通过后占用配额。
     *
     * @param  UploadKind|string  $kind
     */
    public function hit(int $userId, UploadKind|string $kind, ?string $ip = null): void
    {
        $kindEnum = UploadKind::tryFromMixed($kind) ?? UploadKind::Image;
        $kind = $kindEnum->value;
        $ip = $ip ? trim($ip) : null;

        $userMinLimit = $kindEnum->isVideo() ? self::VIDEO_PER_USER_PER_MINUTE : self::PER_USER_PER_MINUTE;
        $userHourLimit = $kindEnum->isVideo() ? self::VIDEO_PER_USER_HOURLY : self::PER_USER_HOURLY;

        $userMinKey = $this->userMinuteKey($userId, $kind);
        $userMinCount = (int) Cache::get($userMinKey, 0);
        if ($userMinCount >= $userMinLimit) {
            throw ValidationException::withMessages([
                'type' => '上传请求过于频繁，请稍后再试',
            ]);
        }

        $userHourKey = $this->userHourKey($userId, $kind);
        $userHourCount = (int) Cache::get($userHourKey, 0);
        if ($userHourCount >= $userHourLimit) {
            throw ValidationException::withMessages([
                'type' => '一小时内上传次数过多，请稍后再试',
            ]);
        }

        if ($ip) {
            $ipMinKey = $this->ipMinuteKey($ip);
            $ipMinCount = (int) Cache::get($ipMinKey, 0);
            if ($ipMinCount >= self::PER_IP_PER_MINUTE) {
                throw ValidationException::withMessages([
                    'type' => '本机上传过于频繁，请稍后再试',
                ]);
            }

            $ipHourKey = $this->ipHourKey($ip);
            $ipHourCount = (int) Cache::get($ipHourKey, 0);
            if ($ipHourCount >= self::PER_IP_HOURLY) {
                throw ValidationException::withMessages([
                    'type' => '本机一小时内上传次数过多，请稍后再试',
                ]);
            }
        }

        $this->bump($userMinKey, now()->addMinute());
        $this->bump($userHourKey, now()->addHour());

        if ($ip) {
            $this->bump($this->ipMinuteKey($ip), now()->addMinute());
            $this->bump($this->ipHourKey($ip), now()->addHour());
        }
    }

    private function bump(string $key, \DateTimeInterface $ttl): void
    {
        if (! Cache::has($key)) {
            Cache::put($key, 1, $ttl);
        } else {
            Cache::increment($key);
        }
    }

    private function userMinuteKey(int $userId, string $kind): string
    {
        return "media_rl:u:{$userId}:{$kind}:m";
    }

    private function userHourKey(int $userId, string $kind): string
    {
        return "media_rl:u:{$userId}:{$kind}:h";
    }

    private function ipMinuteKey(string $ip): string
    {
        return "media_rl:ip:{$ip}:m";
    }

    private function ipHourKey(string $ip): string
    {
        return "media_rl:ip:{$ip}:h";
    }
}
