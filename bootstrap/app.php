<?php
use App\Http\Middleware\FormatApiResponse;
use App\Http\Middleware\OptionalSanctumAuth;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.optional' => OptionalSanctumAuth::class,
        ]);
        // 统一 API JSON 信封
        $middleware->appendToGroup('api', FormatApiResponse::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $e) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return ApiResponse::error(
                    422,
                    collect($e->errors())->flatten()->first() ?: '校验失败',
                    ['errors' => $e->errors()],
                    422,
                );
            }

            if ($e instanceof AuthenticationException) {
                return ApiResponse::error(401, '未授权', null, 401);
            }

            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
                $msg = $e->getMessage() !== '' ? $e->getMessage() : match ($status) {
                    401 => '未授权',
                    403 => '禁止访问',
                    404 => '资源不存在',
                    429 => '请求过于频繁',
                    default => '请求失败',
                };

                return ApiResponse::error($status, $msg, null, $status);
            }

            return null;
        });
    })->create();
