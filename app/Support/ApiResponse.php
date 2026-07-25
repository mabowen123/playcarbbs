<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * 统一 API 响应：{"code":0,"data":{},"msg":"ok"}
 */
class ApiResponse
{
    public static function success(mixed $data = null, string $msg = 'ok', int $httpStatus = 200, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'code' => 0,
            'data' => $data,
            'msg' => $msg,
        ], $extra), $httpStatus);
    }

    public static function error(int $code, string $msg, mixed $data = null, ?int $httpStatus = null): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'data' => $data ?? new \stdClass,
            'msg' => $msg,
        ], $httpStatus ?? ($code >= 100 && $code < 600 ? $code : 400));
    }
}
