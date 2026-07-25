<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 将 /api/* JSON 响应统一为 { code, data, msg }（成功 code=0）。
 * 兼容控制器现有 data/message/meta/links 与 Resource 集合结构。
 */
class FormatApiResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->is('api/*')) {
            return $response;
        }

        if (! $response instanceof JsonResponse) {
            return $response;
        }

        $payload = $response->getData(true);
        if (! is_array($payload)) {
            return $response;
        }

        // 已是统一格式
        if (array_key_exists('code', $payload) && array_key_exists('msg', $payload)) {
            return $response;
        }

        $status = $response->getStatusCode();

        if ($status >= 400) {
            $msg = (string) ($payload['msg'] ?? $payload['message'] ?? $this->defaultErrorMsg($status));
            $data = new \stdClass;
            if (isset($payload['errors']) && is_array($payload['errors'])) {
                $data = ['errors' => $payload['errors']];
            } elseif (array_key_exists('data', $payload)) {
                $data = $payload['data'] ?? new \stdClass;
            }

            $response->setData([
                'code' => $status,
                'data' => $data,
                'msg' => $msg,
            ]);

            return $response;
        }

        $msg = (string) ($payload['msg'] ?? $payload['message'] ?? 'ok');
        $data = array_key_exists('data', $payload) ? $payload['data'] : $payload;

        $out = [
            'code' => 0,
            'data' => $data,
            'msg' => $msg,
        ];

        if (isset($payload['meta'])) {
            $out['meta'] = $payload['meta'];
        }
        if (isset($payload['links'])) {
            $out['links'] = $payload['links'];
        }

        $response->setData($out);

        return $response;
    }

    private function defaultErrorMsg(int $status): string
    {
        return match ($status) {
            401 => '未授权',
            403 => '禁止访问',
            404 => '资源不存在',
            422 => '校验失败',
            429 => '请求过于频繁',
            503 => '服务暂不可用',
            default => '请求失败',
        };
    }
}
