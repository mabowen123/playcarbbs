<?php

namespace Tests\Feature\Api;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use App\Support\Admin\ContentPresentation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * 后台治理状态对 C 端读模型的闭环：下架 / 隐藏 / 拉黑 / 禁用。
 */
class GovernanceModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hidden_post_is_404_for_others_but_visible_to_author(): void
    {
        $author = User::factory()->create(['username' => 'author_g']);
        $other = User::factory()->create(['username' => 'other_g']);

        Sanctum::actingAs($author);
        $id = $this->postJson('/api/v1/posts', ['content' => 'will hide'])->json('data.id');

        Post::query()->whereKey($id)->update(['status' => 'hidden']);

        Sanctum::actingAs($author);
        $this->getJson("/api/v1/posts/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        Sanctum::actingAs($other);
        $this->getJson("/api/v1/posts/{$id}")->assertNotFound();

        $this->getJson("/api/v1/posts/{$id}")->assertNotFound();
    }

    public function test_hidden_comment_is_excluded_from_list(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $postId = $this->postJson('/api/v1/posts', ['content' => 'post for comments'])->json('data.id');
        $commentId = $this->postJson("/api/v1/posts/{$postId}/comments", ['content' => 'secret'])->json('data.id');

        Comment::query()->whereKey($commentId)->update(['status' => 'hidden']);

        $list = $this->getJson("/api/v1/posts/{$postId}/comments")->assertOk()->json('data');
        $ids = collect($list)->pluck('id')->all();
        $this->assertNotContains($commentId, $ids);
    }

    public function test_blocked_topic_is_404_and_not_in_hot(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/posts', ['content' => 'talk #治理话题#'])->assertCreated();

        $topic = Topic::query()->where('name', '治理话题')->firstOrFail();
        $topic->update(['is_blocked' => true, 'hot_score' => 10]);

        $this->getJson('/api/v1/topics/'.$topic->slug)->assertNotFound();

        $hot = $this->getJson('/api/v1/topics/hot')->assertOk()->json('data');
        $this->assertFalse(collect($hot)->contains(fn ($row) => ($row['id'] ?? null) === $topic->id));
    }

    public function test_disabled_user_cannot_login_and_profile_hidden(): void
    {
        User::factory()->create([
            'username' => 'banned_u',
            'email' => 'banned_u@example.com',
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'banned_u',
            'password' => 'password',
        ])->assertStatus(403);

        $this->getJson('/api/v1/users/banned_u')->assertNotFound();

        $search = $this->getJson('/api/v1/search?q=banned_u')->assertOk()->json('data.users');
        $this->assertFalse(collect($search ?? [])->contains(fn ($row) => ($row['username'] ?? null) === 'banned_u'));
    }

    public function test_admin_content_presentation_urls_omit_admin_prefix(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $postId = $this->postJson('/api/v1/posts', ['content' => 'url probe'])->json('data.id');
        $commentId = $this->postJson("/api/v1/posts/{$postId}/comments", ['content' => 'c'])->json('data.id');

        $post = Post::query()->findOrFail($postId);
        $comment = Comment::query()->findOrFail($commentId);

        $userUrl = (string) ContentPresentation::userUrl($user);
        $postUrl = (string) ContentPresentation::postUrl($post);
        $commentUrl = (string) ContentPresentation::commentUrl($comment);

        $this->assertStringContainsString('/members/'.$user->id.'/edit', $userUrl);
        $this->assertStringContainsString('/posts/'.$post->id.'/edit', $postUrl);
        $this->assertStringContainsString('/comments/'.$comment->id.'/edit', $commentUrl);
        $this->assertStringNotContainsString('/admin/members', $userUrl);
        $this->assertStringNotContainsString('/admin/posts', $postUrl);
        $this->assertStringNotContainsString('/admin/comments', $commentUrl);
    }

    public function test_content_presentation_accepts_enums(): void
    {
        $author = User::factory()->create();
        Sanctum::actingAs($author);
        $id = $this->postJson('/api/v1/posts', ['content' => 'enum labels'])->json('data.id');
        $post = Post::query()->findOrFail($id);

        $this->assertIsString(\App\Support\Admin\ContentPresentation::postType($post->type));
        $this->assertIsString(\App\Support\Admin\ContentPresentation::statusPost($post->status));
        $this->assertSame('原创', \App\Support\Admin\ContentPresentation::postType($post->type));
        $this->assertSame('已发布', \App\Support\Admin\ContentPresentation::statusPost($post->status));
        $this->assertStringContainsString('enum labels', \App\Support\Admin\ContentPresentation::postSummary($post));
    }

}
