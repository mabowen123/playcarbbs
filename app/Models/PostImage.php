<?php

namespace App\Models;

use App\Enums\Media\MediaType;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostImage extends Model
{
    protected $fillable = ['post_id', 'path', 'sort', 'media_type'];

    protected $appends = ['url'];

    protected $attributes = [
        'media_type' => 'image',
    ];

    protected function casts(): array
    {
        return [
            'media_type' => MediaType::class,
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function getUrlAttribute(): string
    {
        return (string) MediaUrl::resolve($this->path);
    }

    public function isVideo(): bool
    {
        $type = $this->media_type instanceof MediaType
            ? $this->media_type
            : MediaType::tryFromMixed($this->media_type);

        return ($type?->isVideo() ?? false)
            || preg_match('/\.(mp4|webm|mov)(\?|$)/i', (string) $this->path) === 1;
    }
}
