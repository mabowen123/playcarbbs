<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Topic extends Model
{
    protected $fillable = ['name', 'slug', 'posts_count', 'hot_score', 'is_blocked'];

    protected function casts(): array
    {
        return ['is_blocked' => 'boolean'];
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class)->withTimestamps();
    }

    /**
     * 生成 URL 友好 slug。
     * 中文等非 ASCII 名称保留字面（空格转 -），避免 Str::slug 清空后只能用 hash、与前端 #话题# 跳转不一致。
     */
    public static function makeSlug(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return 't-'.substr(md5((string) microtime(true)), 0, 12);
        }

        // 先尝试 Laravel 默认（英文/可音译）
        $ascii = Str::slug($name);
        if ($ascii !== '') {
            return $ascii;
        }

        // 保留 Unicode 字母数字，空白折叠为 -
        $slug = preg_replace('/\s+/u', '-', $name) ?? '';
        $slug = preg_replace('/[^\p{L}\p{N}\-_]+/u', '', $slug) ?? '';
        $slug = trim($slug, '-_');

        if ($slug === '') {
            return 't-'.substr(md5($name), 0, 12);
        }

        // 与 name 唯一约束配合：slug 过长时截断（string 默认 255）
        if (mb_strlen($slug) > 180) {
            $slug = mb_substr($slug, 0, 180);
        }

        return $slug;
    }

    /**
     * 保证 slug 全局唯一（与 name 不同的行不冲突）。
     */
    public static function uniqueSlugFor(string $name): string
    {
        $base = static::makeSlug($name);
        $slug = $base;
        $i = 0;
        while (
            static::query()
                ->where('slug', $slug)
                ->where('name', '!=', $name)
                ->exists()
        ) {
            $i++;
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /**
     * C 端路由键解析：支持 slug、话题名，以及历史 hash slug。
     * 已拉黑话题返回 null（由调用方 404）。
     */
    public static function findPublicByRouteKey(string $key): ?self
    {
        $key = trim(rawurldecode($key));
        if ($key === '') {
            return null;
        }

        return static::query()
            ->where('is_blocked', false)
            ->where(function ($q) use ($key) {
                $q->where('slug', $key)->orWhere('name', $key);
            })
            ->first();
    }
}
