<?php

use Illuminate\Support\Facades\Route;

/*
| 本地三域名：
| - playcardbbs.test        → nginx 静态前端（不进 Laravel）
| - api.playcardbbs.test    → API；根路径给探测用
| - admin.playcardbbs.test  → Filament（AdminPanelProvider domain + path ''）
*/
Route::get('/', function () {
    $host = request()->getHost();

    if ($host === 'api.playcardbbs.test' || str_starts_with($host, 'api.')) {
        return response()->json([
            'code' => 0,
            'data' => [
                'service' => 'playcarbbs-api',
                'health' => url('/api/v1/health'),
            ],
            'msg' => 'ok',
        ]);
    }

    // admin 子域由 Filament 接管 /；其它 host 兜底提示
    return response(
        '<!doctype html><meta charset="utf-8"><title>PlayCarBBS</title>'
        .'<p>请访问前端 <a href="http://playcardbbs.test">playcardbbs.test</a>、'
        .'API <a href="http://api.playcardbbs.test/api/v1/health">api.playcardbbs.test</a>、'
        .'后台 <a href="http://admin.playcardbbs.test">admin.playcardbbs.test</a>。</p>',
        200,
        ['Content-Type' => 'text/html; charset=utf-8']
    );
});
