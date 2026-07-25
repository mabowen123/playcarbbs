<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * 出站邮件统一频率限制（按收件邮箱 + 可选 IP）。
 */
class MailRateLimiter
{
    /** 同一收件邮箱最短间隔（秒） */
    public const PER_EMAIL_COOLDOWN = 60;

    /** 同一收件邮箱每小时上限 */
    public const PER_EMAIL_HOURLY = 10;

    /** 同一 IP 每分钟上限 */
    public const PER_IP_PER_MINUTE = 5;

    /** 同一 IP 每小时上限 */
    public const PER_IP_HOURLY = 20;

    /**
     * 发送前校验；通过后占用配额。
     *
     * @return array{cooldown: int}
     */
    public function hit(string $email, ?string $ip = null, string $channel = 'default'): array
    {
        $email = strtolower(trim($email));
        $ip = $ip ? trim($ip) : null;

        $cooldownKey = $this->cooldownKey($channel, $email);
        if (Cache::has($cooldownKey)) {
            $retry = max(1, (int) Cache::get($cooldownKey) - time());
            throw ValidationException::withMessages([
                'email' => "发送过于频繁，请 {$retry} 秒后再试",
            ]);
        }

        $emailHourKey = $this->emailHourKey($channel, $email);
        $emailHourCount = (int) Cache::get($emailHourKey, 0);
        if ($emailHourCount >= self::PER_EMAIL_HOURLY) {
            throw ValidationException::withMessages([
                'email' => '该邮箱一小时内请求次数过多，请稍后再试',
            ]);
        }

        if ($ip) {
            $ipMinKey = $this->ipMinuteKey($channel, $ip);
            $ipMinCount = (int) Cache::get($ipMinKey, 0);
            if ($ipMinCount >= self::PER_IP_PER_MINUTE) {
                throw ValidationException::withMessages([
                    'email' => '请求过于频繁，请稍后再试',
                ]);
            }

            $ipHourKey = $this->ipHourKey($channel, $ip);
            $ipHourCount = (int) Cache::get($ipHourKey, 0);
            if ($ipHourCount >= self::PER_IP_HOURLY) {
                throw ValidationException::withMessages([
                    'email' => '本机请求次数过多，请一小时后再试',
                ]);
            }
        }

        $unlockAt = time() + self::PER_EMAIL_COOLDOWN;
        Cache::put($cooldownKey, $unlockAt, self::PER_EMAIL_COOLDOWN);

        Cache::put($emailHourKey, $emailHourCount + 1, now()->addHour());

        if ($ip) {
            $ipMinKey = $this->ipMinuteKey($channel, $ip);
            $ipHourKey = $this->ipHourKey($channel, $ip);
            // increment with expiry
            if (! Cache::has($ipMinKey)) {
                Cache::put($ipMinKey, 1, now()->addMinute());
            } else {
                Cache::increment($ipMinKey);
            }
            if (! Cache::has($ipHourKey)) {
                Cache::put($ipHourKey, 1, now()->addHour());
            } else {
                Cache::increment($ipHourKey);
            }
        }

        return ['cooldown' => self::PER_EMAIL_COOLDOWN];
    }

    public function forgetCooldown(string $email, string $channel = 'default'): void
    {
        Cache::forget($this->cooldownKey($channel, strtolower(trim($email))));
    }

    private function cooldownKey(string $channel, string $email): string
    {
        return "mail_rl:{$channel}:cd:{$email}";
    }

    private function emailHourKey(string $channel, string $email): string
    {
        return "mail_rl:{$channel}:eh:{$email}";
    }

    private function ipMinuteKey(string $channel, string $ip): string
    {
        return "mail_rl:{$channel}:im:{$ip}";
    }

    private function ipHourKey(string $channel, string $ip): string
    {
        return "mail_rl:{$channel}:ih:{$ip}";
    }
}
