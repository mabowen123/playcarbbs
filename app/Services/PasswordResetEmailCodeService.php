<?php

namespace App\Services;

use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * 忘记密码：邮箱 6 位验证码（Cache），限频与注册通道隔离。
 *
 * 安全约定：未注册邮箱也返回成功结构，不泄露账号是否存在；仅已注册且启用账号真正发信。
 */
class PasswordResetEmailCodeService
{
    public const TTL_SECONDS = 600;

    public const CHANNEL = 'password_reset_code';

    public function __construct(
        private readonly MailRateLimiter $rateLimiter,
    ) {}

    public function cacheKey(string $email): string
    {
        return 'password_reset_email_code:'.strtolower($email);
    }

    /**
     * @return array{cooldown: int, expires_in: int}
     */
    public function send(string $email, ?string $ip = null): array
    {
        $email = strtolower(trim($email));

        // 始终走限频，防止枚举扫邮箱
        $rate = $this->rateLimiter->hit($email, $ip, self::CHANNEL);

        $user = User::query()->where('email', $email)->first();
        if ($user && $user->is_active) {
            $code = (string) random_int(100000, 999999);

            Cache::put($this->cacheKey($email), [
                'code' => $code,
                'attempts' => 0,
                'user_id' => $user->id,
            ], self::TTL_SECONDS);

            Mail::to($email)->send(new PasswordResetCodeMail($code, self::TTL_SECONDS));
        }

        return [
            'cooldown' => $rate['cooldown'],
            'expires_in' => self::TTL_SECONDS,
        ];
    }

    public function assertValid(string $email, string $code): User
    {
        $email = strtolower(trim($email));
        $payload = Cache::get($this->cacheKey($email));

        if (! is_array($payload) || empty($payload['code'])) {
            throw ValidationException::withMessages([
                'email_code' => '验证码已失效，请重新获取',
            ]);
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= 5) {
            Cache::forget($this->cacheKey($email));
            throw ValidationException::withMessages([
                'email_code' => '验证码错误次数过多，请重新获取',
            ]);
        }

        if (! hash_equals((string) $payload['code'], trim($code))) {
            $payload['attempts'] = $attempts + 1;
            Cache::put($this->cacheKey($email), $payload, self::TTL_SECONDS);
            throw ValidationException::withMessages([
                'email_code' => '邮箱验证码错误',
            ]);
        }

        $user = User::query()->where('email', $email)->first();
        if (! $user || ! $user->is_active) {
            Cache::forget($this->cacheKey($email));
            throw ValidationException::withMessages([
                'email' => '账号不可用，无法重置密码',
            ]);
        }

        return $user;
    }

    public function forget(string $email): void
    {
        $email = strtolower(trim($email));
        Cache::forget($this->cacheKey($email));
        $this->rateLimiter->forgetCooldown($email, self::CHANNEL);
    }
}
