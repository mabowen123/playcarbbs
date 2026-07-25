<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\FeedController;
use App\Http\Controllers\Api\V1\LikeController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\TopicController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['data' => ['status' => 'ok']]));

    Route::post('/auth/register/send-code', [AuthController::class, 'sendRegisterCode'])->middleware('throttle:10,1');
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/password/forgot', [AuthController::class, 'sendPasswordResetCode'])->middleware('throttle:10,1');
    Route::post('/auth/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

    Route::get('/users/{username}', [UserController::class, 'show'])->middleware('auth.optional');
    Route::get('/users/{username}/followers', [UserController::class, 'followers'])->middleware('auth.optional');
    Route::get('/users/{username}/followings', [UserController::class, 'followings'])->middleware('auth.optional');
    Route::get('/users/{username}/posts', [UserController::class, 'posts'])->middleware('auth.optional');

    Route::get('/posts/{id}', [PostController::class, 'show'])->middleware('auth.optional')->whereNumber('id');
    Route::get('/posts/{id}/comments', [CommentController::class, 'index'])->whereNumber('id');
    Route::get('/feed/explore', [FeedController::class, 'explore'])->middleware('auth.optional');
    Route::get('/topics/hot', [TopicController::class, 'hot']);
    Route::get('/topics/{slug}', [TopicController::class, 'show']);
    Route::get('/topics/{slug}/posts', [TopicController::class, 'posts']);
    Route::get('/search', SearchController::class);

    Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::match(['put', 'patch', 'post'], '/me', [UserController::class, 'updateMe']);
        Route::post('/me/password', [UserController::class, 'changePassword']);

        Route::post('/users/{username}/follow', [UserController::class, 'follow']);
        Route::delete('/users/{username}/follow', [UserController::class, 'unfollow']);

        Route::post('/media/upload-token', [MediaController::class, 'uploadToken'])->middleware('throttle:60,1');
        Route::post('/posts', [PostController::class, 'store']);
        Route::delete('/posts/{id}', [PostController::class, 'destroy'])->whereNumber('id');
        Route::post('/posts/{id}/repost', [PostController::class, 'repost'])->whereNumber('id');
        Route::post('/posts/{id}/quote', [PostController::class, 'quote'])->whereNumber('id');
        Route::post('/posts/{id}/like', [LikeController::class, 'likePost'])->whereNumber('id');
        Route::delete('/posts/{id}/like', [LikeController::class, 'unlikePost'])->whereNumber('id');
        Route::post('/posts/{id}/comments', [CommentController::class, 'store'])->whereNumber('id');
        Route::delete('/comments/{id}', [CommentController::class, 'destroy'])->whereNumber('id');
        Route::post('/comments/{id}/like', [LikeController::class, 'likeComment'])->whereNumber('id');
        Route::delete('/comments/{id}/like', [LikeController::class, 'unlikeComment'])->whereNumber('id');

        Route::get('/feed/home', [FeedController::class, 'home']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/read', [NotificationController::class, 'markRead']);

        Route::get('/conversations', [MessageController::class, 'conversations']);
        Route::post('/conversations', [MessageController::class, 'open']);
        Route::get('/conversations/{id}/messages', [MessageController::class, 'messages'])->whereNumber('id');
        Route::post('/conversations/{id}/messages', [MessageController::class, 'send'])->whereNumber('id');
        Route::post('/conversations/{id}/read', [MessageController::class, 'read'])->whereNumber('id');
        Route::get('/messages/unread-count', [MessageController::class, 'unreadCount']);
    });
});
