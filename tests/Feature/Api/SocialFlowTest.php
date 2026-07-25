<?php

namespace Tests\Feature\Api;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Services\PasswordResetEmailCodeService;
use App\Services\RegisterEmailCodeService;
use App\Mail\PasswordResetCodeMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SocialFlowTest extends TestCase
{
    use RefreshDatabase;

    private function plantRegisterCode(string $email, string $code = '123456'): void
    {
        $svc = app(RegisterEmailCodeService::class);
        Cache::put($svc->cacheKey($email), ['code' => $code, 'attempts' => 0], RegisterEmailCodeService::TTL_SECONDS);
    }

    public function test_register_login_post_follow_feed_like_comment_repost(): void
    {
        Storage::fake('public');

        $this->plantRegisterCode('alice@example.com');
        $reg = $this->postJson('/api/v1/auth/register', [
            'name' => 'Alice',
            'username' => 'alice',
            'email' => 'alice@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'email_code' => '123456',
            'agree_policies' => true,
        ]);
        $reg->assertCreated();
        $reg->assertJsonPath('data.user.username', 'alice');
        $this->assertNotEmpty($reg->json('data.token'));

        $alice = User::query()->where('username', 'alice')->firstOrFail();
        $bob = User::factory()->create(['username' => 'bob', 'email' => 'bob@example.com']);

        Sanctum::actingAs($alice);
        $this->postJson('/api/v1/users/bob/follow')->assertOk();

        Sanctum::actingAs($bob);
        $post = $this->postJson('/api/v1/posts', [
            'content' => 'hello #汽车# @alice',
        ]);
        $post->assertCreated();
        $post->assertJsonPath('data.author.username', 'bob');
        $postId = $post->json('data.id');

        Sanctum::actingAs($alice);
        $this->getJson('/api/v1/feed/home')
            ->assertOk()
            ->assertJsonPath('data.0.id', $postId);

        $this->postJson("/api/v1/posts/{$postId}/like")->assertOk();
        $this->postJson("/api/v1/posts/{$postId}/comments", ['content' => 'nice'])->assertCreated();
        $this->postJson("/api/v1/posts/{$postId}/repost")->assertCreated();
        $this->getJson('/api/v1/notifications/unread-count')->assertOk();
        $this->postJson('/api/v1/conversations', ['username' => 'bob'])->assertCreated();
    }

    public function test_disabled_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'dead',
            'email' => 'dead@example.com',
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'dead',
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_register_requires_policy_agreement(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'NoAgree',
            'username' => 'noagree',
            'email' => 'noagree@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertStatus(422)->assertJsonPath('code', 422)->assertJsonStructure(['data' => ['errors' => ['agree_policies']]]);
    }

    public function test_register_requires_email(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'NoEmail',
            'username' => 'noemail',
            'password' => 'password',
            'password_confirmation' => 'password',
            'agree_policies' => true,
        ])->assertStatus(422)->assertJsonPath('code', 422)->assertJsonStructure(['data' => ['errors' => ['email']]]);
    }

    public function test_upload_token_requires_auth_and_qiniu_config(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        config([
            'services.qiniu.access_key' => null,
            'services.qiniu.secret_key' => null,
            'services.qiniu.bucket' => null,
            'services.qiniu.domain' => null,
        ]);

        $this->postJson('/api/v1/media/upload-token', ['type' => 'image', 'ext' => 'jpg'])
            ->assertStatus(503);
    }

    public function test_upload_token_is_rate_limited_per_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        config([
            'services.qiniu.access_key' => 'ak-test',
            'services.qiniu.secret_key' => 'sk-test',
            'services.qiniu.bucket' => 'playcarbbs',
            'services.qiniu.domain' => 'http://example.test',
        ]);

        $limit = \App\Services\MediaUploadRateLimiter::PER_USER_PER_MINUTE;
        for ($i = 0; $i < $limit; $i++) {
            $this->postJson('/api/v1/media/upload-token', ['type' => 'image', 'ext' => 'jpg'])
                ->assertOk()
                ->assertJsonPath('code', 0);
        }

        $this->postJson('/api/v1/media/upload-token', ['type' => 'image', 'ext' => 'jpg'])
            ->assertStatus(422)
            ->assertJsonPath('code', 422);
    }

    public function test_video_upload_token_has_stricter_rate_limit(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        config([
            'services.qiniu.access_key' => 'ak-test',
            'services.qiniu.secret_key' => 'sk-test',
            'services.qiniu.bucket' => 'playcarbbs',
            'services.qiniu.domain' => 'http://example.test',
        ]);

        $limit = \App\Services\MediaUploadRateLimiter::VIDEO_PER_USER_PER_MINUTE;
        for ($i = 0; $i < $limit; $i++) {
            $this->postJson('/api/v1/media/upload-token', ['type' => 'video', 'ext' => 'mp4'])
                ->assertOk();
        }

        $this->postJson('/api/v1/media/upload-token', ['type' => 'video', 'ext' => 'mp4'])
            ->assertStatus(422);
    }

    public function test_guest_can_browse_explore_and_post_detail(): void
    {
        $author = User::factory()->create(['username' => 'author1']);
        $post = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'public post',
            'status' => 'published',
            'type' => 'original',
        ]);

        $this->getJson('/api/v1/feed/explore')->assertOk();
        $this->getJson("/api/v1/posts/{$post->id}")->assertOk()
            ->assertJsonPath('data.id', $post->id);
        $this->getJson('/api/v1/users/author1')->assertOk()
            ->assertJsonPath('data.username', 'author1');
    }

    public function test_public_user_route_rejects_numeric_id(): void
    {
        $user = User::factory()->create(['username' => 'not_number']);

        $this->getJson('/api/v1/users/'.$user->id)->assertNotFound();
        $this->getJson('/api/v1/users/not_number')->assertOk();
    }

    public function test_hidden_post_not_visible_to_others(): void
    {
        $owner = User::factory()->create(['username' => 'owner_h']);
        $other = User::factory()->create(['username' => 'other_h']);
        $post = Post::query()->create([
            'user_id' => $owner->id,
            'content' => 'secret',
            'status' => 'hidden',
            'type' => 'original',
        ]);

        $this->getJson("/api/v1/posts/{$post->id}")->assertNotFound();

        Sanctum::actingAs($other);
        $this->getJson("/api/v1/posts/{$post->id}")->assertNotFound();

        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/posts/{$post->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $post->id);
    }

    public function test_pure_repost_is_idempotent_same_id(): void
    {
        $author = User::factory()->create(['username' => 'orig']);
        $fan = User::factory()->create(['username' => 'fan']);
        $post = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'root',
            'status' => 'published',
            'type' => 'original',
        ]);

        Sanctum::actingAs($fan);
        $r1 = $this->postJson("/api/v1/posts/{$post->id}/repost")->assertCreated();
        $r2 = $this->postJson("/api/v1/posts/{$post->id}/repost")->assertCreated();

        $this->assertSame($r1->json('data.id'), $r2->json('data.id'));
        $this->assertSame(1, Post::query()->where('user_id', $fan->id)->where('type', 'repost')->count());
    }

    public function test_comment_parent_must_belong_to_same_post(): void
    {
        $u = User::factory()->create(['username' => 'cuser']);
        $p1 = Post::query()->create([
            'user_id' => $u->id,
            'content' => 'p1',
            'status' => 'published',
            'type' => 'original',
        ]);
        $p2 = Post::query()->create([
            'user_id' => $u->id,
            'content' => 'p2',
            'status' => 'published',
            'type' => 'original',
        ]);
        $c1 = Comment::query()->create([
            'post_id' => $p1->id,
            'user_id' => $u->id,
            'parent_id' => null,
            'root_id' => null,
            'path' => 'tmp',
            'depth' => 0,
            'content' => 'on p1',
            'status' => 'published',
        ]);
        $c1->update(['path' => (string) $c1->id, 'root_id' => $c1->id]);

        Sanctum::actingAs($u);
        $this->postJson("/api/v1/posts/{$p2->id}/comments", [
            'content' => 'wrong parent',
            'parent_id' => $c1->id,
        ])->assertNotFound();
    }

    public function test_message_access_forbidden_for_outsider(): void
    {
        $a = User::factory()->create(['username' => 'msg_a']);
        $b = User::factory()->create(['username' => 'msg_b']);
        $c = User::factory()->create(['username' => 'msg_c']);

        Sanctum::actingAs($a);
        $conv = $this->postJson('/api/v1/conversations', ['username' => 'msg_b'])
            ->assertCreated()
            ->json('data.id');

        $this->assertNotNull($conv);

        $this->postJson("/api/v1/conversations/{$conv}/messages", ['body' => 'hi b'])
            ->assertCreated();

        Sanctum::actingAs($c);
        $this->getJson("/api/v1/conversations/{$conv}/messages")
            ->assertForbidden();
        $this->postJson("/api/v1/conversations/{$conv}/messages", ['body' => 'intrude'])
            ->assertForbidden();
    }

    public function test_like_creates_database_notification_for_owner(): void
    {
        $owner = User::factory()->create(['username' => 'liked_owner']);
        $fan = User::factory()->create(['username' => 'liker']);
        $post = Post::query()->create([
            'user_id' => $owner->id,
            'content' => 'like me',
            'status' => 'published',
            'type' => 'original',
        ]);

        Sanctum::actingAs($fan);
        $this->postJson("/api/v1/posts/{$post->id}/like")->assertOk();

        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(1, $owner->fresh()->unreadNotifications()->count());

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.count', 1);
    }

    public function test_search_endpoint_returns_structure(): void
    {
        User::factory()->create(['username' => 'searchable_user', 'name' => 'Searchable']);
        Post::query()->create([
            'user_id' => User::factory()->create()->id,
            'content' => 'unique_keyword_xyz_car',
            'status' => 'published',
            'type' => 'original',
        ]);

        $this->getJson('/api/v1/search?q=searchable')
            ->assertOk()
            ->assertJsonStructure(['data' => ['users', 'posts', 'topics']]);
    }

    public function test_register_requires_email_code(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'NoCode',
            'username' => 'nocode',
            'email' => 'nocode@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'agree_policies' => true,
        ])->assertStatus(422)->assertJsonPath('code', 422)->assertJsonStructure(['data' => ['errors' => ['email_code']]]);
    }

    public function test_send_register_code_and_register(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/register/send-code', [
            'email' => 'coder@example.com',
        ])->assertOk()->assertJsonPath('msg', '验证码已发送，请查收邮箱');

        Mail::assertSent(\App\Mail\RegisterVerificationCodeMail::class);

        $payload = Cache::get(app(RegisterEmailCodeService::class)->cacheKey('coder@example.com'));
        $this->assertIsArray($payload);
        $code = $payload['code'];

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Coder',
            'username' => 'coder',
            'email' => 'coder@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'email_code' => $code,
            'agree_policies' => true,
        ])->assertCreated()->assertJsonPath('data.user.email', 'coder@example.com');
    }

    public function test_register_rejects_wrong_email_code(): void
    {
        $this->plantRegisterCode('wrong@example.com', '111111');
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Wrong',
            'username' => 'wrongcode',
            'email' => 'wrong@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'email_code' => '000000',
            'agree_policies' => true,
        ])->assertStatus(422)->assertJsonPath('code', 422)->assertJsonStructure(['data' => ['errors' => ['email_code']]]);
    }


    public function test_quote_requires_content_and_creates_quote_post(): void
    {
        $author = User::factory()->create(['username' => 'quote_src']);
        $reader = User::factory()->create(['username' => 'quote_fan']);
        $post = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'source for quote',
            'status' => 'published',
            'type' => 'original',
        ]);

        Sanctum::actingAs($reader);
        $this->postJson("/api/v1/posts/{$post->id}/quote", [])
            ->assertStatus(422);

        $res = $this->postJson("/api/v1/posts/{$post->id}/quote", [
            'content' => '我的引用评论 #话题#',
        ])->assertCreated();

        $this->assertSame('quote', $res->json('data.type'));
        $this->assertSame($post->id, $res->json('data.repost_of.id'));
        $this->assertSame(1, Post::query()->where('user_id', $reader->id)->where('type', 'quote')->count());
        $this->assertSame(1, $post->fresh()->reposts_count);
    }

    public function test_create_post_with_video_url(): void
    {
        $user = User::factory()->create(['username' => 'videoguy']);
        Sanctum::actingAs($user);

        $url = 'https://example.com/demo/sample.mp4';
        $res = $this->postJson('/api/v1/posts', [
            'content' => 'video post',
            'video_urls' => [$url],
        ])->assertCreated();

        $postId = $res->json('data.id');
        $this->assertDatabaseHas('post_images', [
            'post_id' => $postId,
            'path' => $url,
            'media_type' => 'video',
        ]);
    }

    public function test_update_me_profile_fields(): void
    {
        $user = User::factory()->create([
            'username' => 'settings_user',
            'name' => 'Old Name',
            'bio' => null,
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/me', [
            'username' => 'settings_user_v2',
            'name' => 'New Name',
            'bio' => 'hello bio',
            'gender' => 'female',
            'birthday' => '1998-06-15',
            'location' => 'Shanghai',
            'avatar_path' => 'avatars/'.$user->id.'/a.jpg',
            'cover_path' => 'covers/'.$user->id.'/c.jpg',
        ])->assertOk()
            ->assertJsonPath('data.username', 'settings_user_v2')
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.bio', 'hello bio')
            ->assertJsonPath('data.gender', 'female')
            ->assertJsonPath('data.birthday', '1998-06-15')
            ->assertJsonPath('data.location', 'Shanghai');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'settings_user_v2',
            'name' => 'New Name',
            'bio' => 'hello bio',
            'gender' => 'female',
            'location' => 'Shanghai',
            'avatar_path' => 'avatars/'.$user->id.'/a.jpg',
            'cover_path' => 'covers/'.$user->id.'/c.jpg',
        ]);

        // 纯数字用户名拒绝
        $this->postJson('/api/v1/me', ['username' => '12345'])->assertStatus(422);
    }

    public function test_explore_feed_cursor_meta(): void
    {
        $author = User::factory()->create(['username' => 'cursor_author']);
        $ids = [];
        foreach (range(1, 5) as $i) {
            $ids[] = Post::query()->create([
                'user_id' => $author->id,
                'content' => "post {$i}",
                'status' => 'published',
                'type' => 'original',
            ])->id;
        }

        $page1 = $this->getJson('/api/v1/feed/explore?per_page=2')->assertOk();
        $page1->assertJsonPath('meta.has_more', true);
        $page1->assertJsonPath('meta.sort', 'time_asc');
        $this->assertNotNull($page1->json('meta.next_cursor'));
        $this->assertCount(2, $page1->json('data'));
        // 最早在前
        $this->assertSame($ids[0], $page1->json('data.0.id'));
        $this->assertSame($ids[1], $page1->json('data.1.id'));

        $cursor = $page1->json('meta.next_cursor');
        $this->assertSame($ids[1], $cursor);

        $page2 = $this->getJson('/api/v1/feed/explore?per_page=2&cursor='.$cursor)->assertOk();
        $this->assertCount(2, $page2->json('data'));
        $this->assertSame($ids[2], $page2->json('data.0.id'));
        $this->assertSame($ids[3], $page2->json('data.1.id'));
        $ids1 = collect($page1->json('data'))->pluck('id')->all();
        $ids2 = collect($page2->json('data'))->pluck('id')->all();
        $this->assertSame([], array_values(array_intersect($ids1, $ids2)));
    }

    public function test_explore_feed_orders_by_time_asc(): void
    {
        $author = User::factory()->create(['username' => 'time_author']);
        $older = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'older explore',
            'status' => 'published',
            'type' => 'original',
            'likes_count' => 0,
        ]);
        $newer = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'newer explore',
            'status' => 'published',
            'type' => 'original',
            'likes_count' => 99,
        ]);

        $res = $this->getJson('/api/v1/feed/explore?per_page=10')->assertOk();
        $ids = collect($res->json('data'))->pluck('id')->all();
        $this->assertSame($older->id, $ids[0]);
        $posOlder = array_search($older->id, $ids, true);
        $posNewer = array_search($newer->id, $ids, true);
        $this->assertNotFalse($posOlder);
        $this->assertNotFalse($posNewer);
        $this->assertLessThan($posNewer, $posOlder);
        $res->assertJsonPath('meta.sort', 'time_asc');
    }

    public function test_feed_excludes_own_posts_and_cannot_like_self(): void
    {
        $alice = User::factory()->create(['username' => 'alice_feed']);
        $bob = User::factory()->create(['username' => 'bob_feed']);

        Sanctum::actingAs($alice);
        $own = Post::query()->create([
            'user_id' => $alice->id,
            'content' => 'mine',
            'status' => 'published',
            'type' => 'original',
        ]);
        $other = Post::query()->create([
            'user_id' => $bob->id,
            'content' => 'theirs',
            'status' => 'published',
            'type' => 'original',
        ]);

        $alice->followings()->attach($bob->id);

        $home = $this->getJson('/api/v1/feed/home')->assertOk();
        $homeIds = collect($home->json('data'))->pluck('id')->all();
        $this->assertContains($other->id, $homeIds);
        $this->assertNotContains($own->id, $homeIds);

        $explore = $this->getJson('/api/v1/feed/explore')->assertOk();
        $exploreIds = collect($explore->json('data'))->pluck('id')->all();
        $this->assertContains($other->id, $exploreIds);
        $this->assertNotContains($own->id, $exploreIds);

        $this->postJson("/api/v1/posts/{$own->id}/like")->assertStatus(422);
        $this->postJson("/api/v1/posts/{$other->id}/like")->assertOk();
    }

    public function test_profile_returns_is_following_when_authenticated(): void
    {
        $alice = User::factory()->create(['username' => 'alice_f', 'is_active' => true]);
        $bob = User::factory()->create(['username' => 'bob_f', 'is_active' => true]);
        $alice->followings()->attach($bob->id);

        // 未登录：不返回 is_following
        $guest = $this->getJson('/api/v1/users/bob_f')->assertOk();
        $this->assertArrayNotHasKey('is_following', $guest->json('data'));

        Sanctum::actingAs($alice);
        $this->getJson('/api/v1/users/bob_f')
            ->assertOk()
            ->assertJsonPath('data.is_following', true);

        // 未关注他人
        $carol = User::factory()->create(['username' => 'carol_f', 'is_active' => true]);
        $this->getJson('/api/v1/users/carol_f')
            ->assertOk()
            ->assertJsonPath('data.is_following', false);
    }
    public function test_home_and_topic_posts_order_oldest_first(): void
    {
        $me = User::factory()->create(['is_active' => true]);
        $author = User::factory()->create(['is_active' => true]);
        Sanctum::actingAs($me);
        $me->followings()->attach($author->id);

        $older = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'older post',
            'status' => 'published',
            'type' => 'original',
        ]);
        $newer = Post::query()->create([
            'user_id' => $author->id,
            'content' => 'newer post',
            'status' => 'published',
            'type' => 'original',
        ]);
        $this->assertGreaterThan($older->id, 0);
        $this->assertGreaterThan($newer->id, $older->id);

        $homeIds = collect($this->getJson('/api/v1/feed/home?per_page=20')->assertOk()->json('data'))
            ->pluck('id')
            ->all();
        $this->assertSame(
            [$older->id, $newer->id],
            array_values(array_filter($homeIds, fn ($id) => in_array($id, [$older->id, $newer->id], true))),
        );

        $topic = \App\Models\Topic::query()->create([
            'name' => '时间序测',
            'slug' => '时间序测',
            'posts_count' => 2,
            'hot_score' => 0,
            'is_blocked' => false,
        ]);
        $older->topics()->attach($topic->id);
        $newer->topics()->attach($topic->id);

        $topicIds = collect($this->getJson('/api/v1/topics/'.rawurlencode('时间序测').'/posts')->assertOk()->json('data'))
            ->pluck('id')
            ->all();
        $this->assertSame(
            [$older->id, $newer->id],
            array_values(array_filter($topicIds, fn ($id) => in_array($id, [$older->id, $newer->id], true))),
        );

        $page1 = $this->getJson('/api/v1/feed/home?per_page=1')->assertOk();
        $this->assertSame($older->id, $page1->json('data.0.id'));
        $cursor = $page1->json('meta.next_cursor');
        $this->assertNotNull($cursor);
        $page2 = $this->getJson('/api/v1/feed/home?per_page=1&cursor='.$cursor)->assertOk();
        $this->assertSame($newer->id, $page2->json('data.0.id'));
    }


    private function plantPasswordResetCode(string $email, string $code = '654321'): void
    {
        $svc = app(PasswordResetEmailCodeService::class);
        $user = User::query()->where('email', $email)->first();
        Cache::put($svc->cacheKey($email), [
            'code' => $code,
            'attempts' => 0,
            'user_id' => $user?->id,
        ], PasswordResetEmailCodeService::TTL_SECONDS);
    }

    public function test_password_reset_flow_and_revokes_tokens(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'resetme@example.com',
            'password' => 'old-password',
            'is_active' => true,
        ]);
        $token = $user->createToken('api')->plainTextToken;

        $this->postJson('/api/v1/auth/password/forgot', [
            'email' => 'resetme@example.com',
        ])->assertOk()
            ->assertJsonPath('data.expires_in', PasswordResetEmailCodeService::TTL_SECONDS);

        Mail::assertSent(PasswordResetCodeMail::class);

        $this->plantPasswordResetCode('resetme@example.com', '654321');

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'resetme@example.com',
            'email_code' => '654321',
            'password' => 'new-password1',
            'password_confirmation' => 'new-password1',
        ])->assertOk();

        $user->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('new-password1', $user->password));
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson('/api/v1/auth/login', [
            'login' => 'resetme@example.com',
            'password' => 'new-password1',
        ])->assertOk()->assertJsonStructure(['data' => ['token']]);

        // 旧 token 不可用
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_password_forgot_does_not_reveal_unknown_email(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/password/forgot', [
            'email' => 'nobody@example.com',
        ])->assertOk()
            ->assertJsonPath('data.expires_in', PasswordResetEmailCodeService::TTL_SECONDS);

        Mail::assertNothingSent();
    }

    public function test_password_reset_rejects_wrong_code(): void
    {
        User::factory()->create(['email' => 'badcode@example.com']);
        $this->plantPasswordResetCode('badcode@example.com', '111111');

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'badcode@example.com',
            'email_code' => '000000',
            'password' => 'new-password1',
            'password_confirmation' => 'new-password1',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['email_code']]]);
    }

}

