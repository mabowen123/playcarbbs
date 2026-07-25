<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Media\UploadKind;
use App\Http\Controllers\Controller;
use App\Services\MediaUploadRateLimiter;
use App\Services\Qiniu\QiniuMediaService;
use Illuminate\Http\Request;
use RuntimeException;

class MediaController extends Controller
{
    public function uploadToken(
        Request $request,
        QiniuMediaService $qiniu,
        MediaUploadRateLimiter $rateLimiter
    ) {
        $data = $request->validate([
            'type' => ['required', 'in:'.UploadKind::ruleIn()],
            'ext' => ['nullable', 'string', 'max:10'],
        ]);

        $rateLimiter->hit(
            $request->user()->id,
            $data['type'],
            $request->ip()
        );

        try {
            $payload = $qiniu->issueUploadToken(
                $request->user()->id,
                $data['type'],
                $data['ext'] ?? null
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json(['data' => $payload]);
    }
}
