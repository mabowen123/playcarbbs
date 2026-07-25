<?php

namespace Tests\Feature\Api;

use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TopicRouteKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_chinese_topic_resolves_by_name_and_slug(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/posts', [
            'content' => '好看 #内饰氛围灯#',
        ])->assertCreated();

        $topic = Topic::query()->where('name', '内饰氛围灯')->firstOrFail();

        // 新建中文话题应保留可读 slug（非纯 hash）
        $this->assertSame('内饰氛围灯', $topic->slug);

        $this->getJson('/api/v1/topics/'.rawurlencode($topic->slug))
            ->assertOk()
            ->assertJsonPath('data.name', '内饰氛围灯');

        // 兼容：用 name 作为路由键也能打开（历史前端回退、hash slug 场景）
        $this->getJson('/api/v1/topics/'.rawurlencode('内饰氛围灯'))
            ->assertOk()
            ->assertJsonPath('data.id', $topic->id);

        $this->getJson('/api/v1/topics/'.rawurlencode('内饰氛围灯').'/posts')
            ->assertOk();
    }

    public function test_legacy_hash_slug_still_works_and_name_fallback(): void
    {
        $topic = Topic::query()->create([
            'name' => '老话题',
            'slug' => 't-'.substr(md5('老话题'), 0, 12),
            'posts_count' => 1,
            'hot_score' => 0,
            'is_blocked' => false,
        ]);

        $this->getJson('/api/v1/topics/'.$topic->slug)
            ->assertOk()
            ->assertJsonPath('data.name', '老话题');

        $this->getJson('/api/v1/topics/'.rawurlencode('老话题'))
            ->assertOk()
            ->assertJsonPath('data.id', $topic->id);
    }
}
