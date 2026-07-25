<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\User\Gender;
use App\Enums\Notification\SocialActivityType;
use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserSummaryResource;
use App\Models\User;
use App\Notifications\SocialActivityNotification;
use App\Services\Qiniu\QiniuMediaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * 公开资料仅按 username 查找；拒绝纯数字（防止把用户 id 当路径参数）。
     */
    protected function resolvePublicUser(string $username, bool $requireActive = true): User
    {
        if ($username === '' || preg_match('/^\d+$/', $username)) {
            abort(404);
        }

        $q = User::query()->where('username', $username);
        if ($requireActive) {
            $q->where('is_active', true);
        }

        return $q->firstOrFail();
    }

    public function show(string $username)
    {
        $user = $this->resolvePublicUser($username)
            ->loadCount(['followers', 'followings', 'posts' => fn ($q) => $q->published()]);

        return response()->json(['data' => new UserResource($user)]);
    }

    public function updateMe(Request $request, QiniuMediaService $qiniu)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:50'],
            'username' => [
                'sometimes',
                'string',
                'min:3',
                'max:30',
                'regex:/^[A-Za-z0-9_]+$/',
                'not_regex:/^\d+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'bio' => ['nullable', 'string', 'max:500'],
            // secret=保密, male=男, female=女, other=其他；空串视为清空
            'gender' => ['nullable', 'string', 'in:'.Gender::ruleIn()],
            'birthday' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:1900-01-01'],
            'location' => ['nullable', 'string', 'max:100'],
            // 七牛直传后回写 object key 或完整 URL
            'avatar_path' => ['nullable', 'string', 'max:500'],
            'cover_path' => ['nullable', 'string', 'max:500'],
            // 兼容本地 multipart 上传
            'avatar' => ['nullable', 'image', 'max:5120'],
            'cover' => ['nullable', 'image', 'max:8192'],
        ]);

        if ($request->hasFile('avatar')) {
            $data['avatar_path'] = $request->file('avatar')->store('avatars/'.$user->id, 'public');
        }
        unset($data['avatar']);

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('covers/'.$user->id, 'public');
        }
        unset($data['cover']);

        foreach (['gender', 'location'] as $nullable) {
            if (array_key_exists($nullable, $data) && $data[$nullable] === '') {
                $data[$nullable] = null;
            }
        }

        if (array_key_exists('birthday', $data) && ($data['birthday'] === '' || $data['birthday'] === null)) {
            $data['birthday'] = null;
        }

        if (array_key_exists('avatar_path', $data)) {
            if ($data['avatar_path'] === '' || $data['avatar_path'] === null) {
                $data['avatar_path'] = null;
            } elseif ($qiniu->enabled()) {
                $data['avatar_path'] = $qiniu->assertOwnedMedia($user->id, $data['avatar_path'], 'avatar');
            }
        }

        if (array_key_exists('cover_path', $data)) {
            if ($data['cover_path'] === '' || $data['cover_path'] === null) {
                $data['cover_path'] = null;
            } elseif ($qiniu->enabled()) {
                $data['cover_path'] = $qiniu->assertOwnedMedia($user->id, $data['cover_path'], 'cover');
            }
        }

        $user->fill($data)->save();

        return response()->json(['data' => new UserResource($user->fresh()->loadCount(['followers', 'followings', 'posts']))]);
    }

    public function follow(Request $request, string $username)
    {
        $me = $request->user();
        $target = $this->resolvePublicUser($username);
        if ($me->id === $target->id) {
            return response()->json(['message' => '不能关注自己'], 422);
        }

        $attached = $me->followings()->syncWithoutDetaching([$target->id]);
        if (! empty($attached['attached'])) {
            $target->notify(new SocialActivityNotification(SocialActivityType::Followed, [
                'actor_id' => $me->id,
                'actor_username' => $me->username,
                'actor_avatar_url' => $me->avatarUrl(),
                'entity_type' => 'user',
                'entity_id' => $me->id,
                'message' => $me->username.' 关注了你',
            ]));
        }

        return response()->json(['data' => ['following' => true], 'message' => '已关注']);
    }

    public function unfollow(Request $request, string $username)
    {
        $me = $request->user();
        $target = $this->resolvePublicUser($username);
        $me->followings()->detach($target->id);

        return response()->json(['data' => ['following' => false], 'message' => '已取关']);
    }

    public function followers(string $username)
    {
        $user = $this->resolvePublicUser($username);
        $list = $user->followers()->paginate(20);

        return UserSummaryResource::collection($list)->additional(['message' => null]);
    }

    public function followings(string $username)
    {
        $user = $this->resolvePublicUser($username);
        $list = $user->followings()->paginate(20);

        return UserSummaryResource::collection($list);
    }

    public function posts(string $username)
    {
        $user = $this->resolvePublicUser($username);
        // 用户主页（自己 /u 与他人 /u/:username 共用）：最新帖在上
        $posts = $user->posts()->published()
            ->with(['user', 'images', 'topics', 'repostOf.user', 'repostOf.images'])
            ->orderByDesc('id')
            ->paginate(20);

        return PostResource::collection($posts);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => '当前密码不正确'], 422);
        }

        $user->password = $data['password'];
        $user->save();

        // 可选：吊销其它 token 仅保留当前；简化为仅改密
        return response()->json(['message' => '密码已更新', 'data' => ['ok' => true]]);
    }

}
