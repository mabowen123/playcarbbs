<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * 运维自检：不输出密钥内容，仅检查配置是否齐全与可解析。
 */
class QiniuCheckCommand extends Command
{
    protected $signature = 'qiniu:check';

    protected $description = 'Check Qiniu env configuration (does not print secrets)';

    public function handle(): int
    {
        $keys = [
            'QINIU_ACCESS_KEY',
            'QINIU_SECRET_KEY',
            'QINIU_BUCKET',
            'QINIU_DOMAIN',
            'QINIU_REGION',
        ];

        $missing = [];
        $present = [];
        foreach ($keys as $key) {
            $val = env($key);
            if ($val === null || $val === '') {
                $missing[] = $key;
            } else {
                $present[$key] = $this->mask($key, (string) $val);
            }
        }

        $this->info('Qiniu configuration check');
        $this->table(['Key', 'Status'], array_map(
            fn ($k, $v) => [$k, $v],
            array_keys($present),
            array_values($present),
        ));

        if ($missing !== []) {
            $this->error('Missing: '.implode(', ', $missing));
        } else {
            $this->info('All required keys present.');
        }

        $domain = (string) env('QINIU_DOMAIN', '');
        if ($domain !== '' && ! str_starts_with($domain, 'http://') && ! str_starts_with($domain, 'https://')) {
            $this->warn('QINIU_DOMAIN should include http(s):// scheme for public CDN URLs.');
        }

        $this->line('');
        $this->line('Ops checklist (manual):');
        $this->line('1) Rotate AK/SK if ever leaked; update only .env (never commit).');
        $this->line('2) Qiniu bucket CORS: allow frontend origin (e.g. http://127.0.0.1:5173) methods POST/PUT.');
        $this->line('3) Public domain must resolve; upload-token then client direct upload.');
        $this->line('4) Verify with a real image/video post from SPA.');

        return $missing === [] ? self::SUCCESS : self::FAILURE;
    }

    private function mask(string $key, string $value): string
    {
        if (str_contains($key, 'KEY') || str_contains($key, 'SECRET')) {
            // 永不打印密钥内容，仅长度
            return 'set (len='.strlen($value).')';
        }

        return $value;
    }
}
