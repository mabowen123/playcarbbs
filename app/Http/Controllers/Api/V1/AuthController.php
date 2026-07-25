<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\PasswordResetEmailCodeService;
use App\Services\RegisterEmailCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function sendRegisterCode(Request $request, RegisterEmailCodeService $codes)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $meta = $codes->send($data['email'], $request->ip());

        return response()->json([
            'data' => $meta,
            'message' => '验证码已发送，请查收邮箱',
        ]);
    }

    public function register(Request $request, RegisterEmailCodeService $codes)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9_]{3,30}$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'email_code' => ['required', 'string', 'size:6'],
            // 必须同意服务条款、隐私政策、Cookie 政策
            'agree_policies' => ['accepted'],
        ]);

        $codes->assertValid($data['email'], $data['email_code']);

        $user = User::query()->create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $codes->forget($data['email']);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => new UserResource($user),
            ],
            'message' => '注册成功',
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where(function ($q) use ($data) {
                $q->where('email', $data['login'])
                    ->orWhere('username', $data['login']);
            })
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => '账号或密码错误']);
        }

        if (! $user->is_active) {
            return response()->json(['message' => '账号已被禁用'], 403);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => new UserResource($user->loadCount(['followers', 'followings', 'posts'])),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['data' => null, 'message' => '已退出']);
    }

    public function me(Request $request)
    {
        $user = $request->user()->loadCount(['followers', 'followings', 'posts']);

        return response()->json(['data' => new UserResource($user)]);
    }

    public function sendPasswordResetCode(Request $request, PasswordResetEmailCodeService $codes)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $meta = $codes->send($data['email'], $request->ip());

        return response()->json([
            'data' => $meta,
            'message' => '若该邮箱已注册，验证码将发送至邮箱',
        ]);
    }

    public function resetPassword(Request $request, PasswordResetEmailCodeService $codes)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'email_code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $codes->assertValid($data['email'], $data['email_code']);

        $user->password = $data['password'];
        $user->save();

        $codes->forget($data['email']);

        // 吊销全部 PAT，强制重新登录
        $user->tokens()->delete();

        return response()->json([
            'data' => null,
            'message' => '密码已重置，请使用新密码登录',
        ]);
    }
}
