<?php

namespace App\Services;

use App\Mail\RegisterVerificationCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class RegisterEmailCodeService
{
    public const TTL_SECONDS = 600;

    public const CHANNEL = 'register_code';

    public function __construct(
        private readonly MailRateLimiter $rateLimiter,
    ) {}

    public function cacheKey(string $email): string
    {
        return 'register_email_code:'.strtolower($email);
    }

    /**
     * @return array{cooldown: int, expires_in: int}
     */
    public function send(string $email, ?string $ip = null): array
    {
        $email = strtolower(trim($email));

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => '该邮箱已注册',
            ]);
        }

        $rate = $this->rateLimiter->hit($email, $ip, self::CHANNEL);

        $code = (string) random_int(100000, 999999);

        Cache::put($this->cacheKey($email), [
            'code' => $code,
            'attempts' => 0,
        ], self::TTL_SECONDS);

        Mail::to($email)->send(new RegisterVerificationCodeMail($code, self::TTL_SECONDS));

        return [
            'cooldown' => $rate['cooldown'],
            'expires_in' => self::TTL_SECONDS,
        ];
    }

    public function assertValid(string $email, string $code): void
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
    }

    public function forget(string $email): void
    {
        $email = strtolower(trim($email));
        Cache::forget($this->cacheKey($email));
        $this->rateLimiter->forgetCooldown($email, self::CHANNEL);
    }
}
