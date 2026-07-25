<?php

namespace Database\Seeders;

use App\Actions\CreateComment;
use App\Actions\CreatePost;
use App\Actions\ToggleLike;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 本地/演示用大流量内容：多用户、话题、图/视频 URL、嵌套评论、转发引用、关注。
 * 用法：php artisan db:seed --class=DemoContentSeeder
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $users = collect([
            ['name' => '改装小王', 'username' => 'mod_wang', 'email' => 'mod_wang@example.com', 'bio' => '玩车 · 轮毂 · 排气'],
            ['name' => '赛道阿杰', 'username' => 'track_jay', 'email' => 'track_jay@example.com', 'bio' => '周末山路党'],
            ['name' => '电车阿珍', 'username' => 'ev_zhen', 'email' => 'ev_zhen@example.com', 'bio' => '新能源改装'],
            ['name' => '老司机李', 'username' => 'driver_li', 'email' => 'driver_li@example.com', 'bio' => '十年老车主'],
            ['name' => '摄影阿猫', 'username' => 'photo_cat', 'email' => 'photo_cat@example.com', 'bio' => '静态摄影'],
            ['name' => 'Demo用户', 'username' => 'demo', 'email' => 'demo@example.com', 'bio' => '演示账号 password'],
            ['name' => '夜跑阿飞', 'username' => 'night_fei', 'email' => 'night_fei@example.com', 'bio' => '夜跑 + 卡钳'],
            ['name' => '内饰控', 'username' => 'interior_fan', 'email' => 'interior@example.com', 'bio' => '氛围灯爱好者'],
        ])->map(function (array $row) use ($password) {
            return User::query()->updateOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'username' => $row['username'],
                    'password' => $password,
                    'bio' => $row['bio'],
                    'is_active' => true,
                ]
            );
        });

        // 互相关注形成关注流
        foreach ($users as $u) {
            foreach ($users as $other) {
                if ($u->id === $other->id) {
                    continue;
                }
                if (random_int(0, 100) < 55) {
                    $u->followings()->syncWithoutDetaching([$other->id]);
                }
            }
        }

        $createPost = app(CreatePost::class);
        $createComment = app(CreateComment::class);
        $toggleLike = app(ToggleLike::class);

        $topics = [
            '轮毂改装', '排气声浪', '刹车升级', '空力套件', '电车续航',
            '赛道日', '洗车打蜡', '故障灯', '内饰氛围灯', 'PlayCarBBS',
        ];

        $sampleImages = [
            'https://picsum.photos/seed/playcar1/800/600',
            'https://picsum.photos/seed/playcar2/800/600',
            'https://picsum.photos/seed/playcar3/800/600',
            'https://picsum.photos/seed/playcar4/800/600',
            'https://picsum.photos/seed/playcar5/800/600',
            'https://picsum.photos/seed/playcar6/800/600',
        ];
        // 公开示例 mp4（浏览器可播）
        $sampleVideos = [
            'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
            'https://www.w3schools.com/html/mov_bbb.mp4',
        ];

        $posts = [];
        for ($i = 1; $i <= 48; $i++) {
            $author = $users[$i % $users->count()];
            $topicA = $topics[$i % count($topics)];
            $topicB = $topics[($i + 3) % count($topics)];
            $mention = $users[($i + 1) % $users->count()];

            $content = match ($i % 6) {
                0 => "今天把 #{$topicA}# 调了一下，感觉抓地好多了。@{$mention->username} 周末一起山路？ #{$topicB}#",
                1 => "分享一组静态：#{$topicA}# 光线刚好。#PlayCarBBS#",
                2 => "故障灯又亮了…先记一笔 #故障灯# #{$topicA}# 求排查思路",
                3 => "夜跑结束，#{$topicA}# 温度正常。@{$mention->username}",
                4 => "视频直出：#{$topicA}# 声浪/路试片段 #{$topicB}#",
                default => "日常记录 #{$topicA}# · 第 {$i} 条 demo 内容，欢迎评论转发。",
            };

            $imageKeys = [];
            $videoKeys = [];
            if ($i % 5 === 0) {
                $videoKeys = [$sampleVideos[$i % count($sampleVideos)]];
            } elseif ($i % 3 === 0) {
                $imageKeys = [
                    $sampleImages[$i % count($sampleImages)],
                    $sampleImages[($i + 1) % count($sampleImages)],
                ];
            } elseif ($i % 2 === 0) {
                $imageKeys = [$sampleImages[$i % count($sampleImages)]];
            }

            $post = $createPost->handle($author, [
                'content' => $content,
                'type' => 'original',
            ], [], $imageKeys, $videoKeys);
            $posts[] = $post;

            // 评论 + 楼中楼
            $c1 = $createComment->handle($users[($i + 2) % $users->count()], $post, "顶！#{$topicA}# 不错");
            $c2 = $createComment->handle($users[($i + 3) % $users->count()], $post, "求配置表", $c1->id);
            $createComment->handle($author, $post, "配置稍后发 @".$users[($i + 3) % $users->count()]->username, $c2->id);
            if ($i % 4 === 0) {
                $createComment->handle($users[($i + 4) % $users->count()], $post, '同款关注了');
            }

            // 点赞
            try {
                $toggleLike->handle($users[($i + 1) % $users->count()], $post);
            } catch (\Throwable) {
            }
        }

        // 转发 / 引用
        for ($j = 0; $j < 12; $j++) {
            $src = $posts[$j * 3];
            $u = $users[($j + 2) % $users->count()];
            try {
                $createPost->handle($u, [
                    'type' => 'repost',
                    'repost_of_id' => $src->id,
                ]);
            } catch (\Throwable) {
            }
            try {
                $createPost->handle($users[($j + 4) % $users->count()], [
                    'type' => 'quote',
                    'repost_of_id' => $src->id,
                    'content' => '引用一下：这个 #'. $topics[$j % count($topics)] .'# 思路可以。',
                ]);
            } catch (\Throwable) {
            }
        }

        $this->command?->info('DemoContentSeeder done: users='.$users->count().' posts≈'.count($posts).'+reposts password=password');
    }
}
