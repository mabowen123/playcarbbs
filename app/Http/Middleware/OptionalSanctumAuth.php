<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * 公开路由可选解析 Bearer PAT，不强制登录。
 * 用于 hidden 帖作者可见等场景。
 */
class OptionalSanctumAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            return $next($request);
        }

        $token = $request->bearerToken();
        if ($token) {
            $accessToken = PersonalAccessToken::findToken($token);
            $user = $accessToken?->tokenable;
            if ($user) {
                $request->setUserResolver(static fn () => $user);
                auth()->setUser($user);
            }
        }

        return $next($request);
    }
}
