<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 压量造数：默认 100 用户 × 100 帖（可用环境变量缩小）。
 *
 * MASS_USERS=100 MASS_POSTS_PER_USER=100 php artisan db:seed --class=MassLoadSeeder
 *
 * 媒体用占位 URL（不全量真传七牛）。幂等：跳过已有 mass_u% 用户时仍可补帖（见 skip 逻辑）。
 */
class MassLoadSeeder extends Seeder
{
    public function run(): void
    {
        $userCount = max(3, (int) env('MASS_USERS', 100));
        $postsPerUser = max(1, (int) env('MASS_POSTS_PER_USER', 100));
        $now = now();
        $password = Hash::make('password');

        $this->command?->info("MassLoad: users={$userCount}, posts_per_user={$postsPerUser}");

        // —— Topics ——
        $topicNames = [
            '轮毂改装', '排气声浪', '刹车升级', '空力套件', '电车续航',
            '赛道日', '洗车打蜡', '故障灯', '内饰氛围灯', 'PlayCarBBS',
            '卡钳喷色', '避震调教', '轮胎选择', '夜跑', '山路',
            '新能源', '经典车', '摄影棚拍', '改装法规', '油耗',
            '音响改装', '贴膜', '轮毂清洗', '赛道胎', '冷却系统',
            '涡轮', '自然吸气', '四驱', '漂移', '停车场文化',
            '车展', '二手车', '保险理赔', '驾照考试', '自驾游',
            '露营车', '摩托', '卡丁车', '拉力', '方程式',
        ];
        $topicIds = [];
        foreach ($topicNames as $i => $name) {
            $slug = \App\Models\Topic::makeSlug($name);
            $id = DB::table('topics')->where('name', $name)->value('id');
            if (! $id) {
                $id = DB::table('topics')->insertGetId([
                    'name' => $name,
                    'slug' => $slug.'-'.$i,
                    'posts_count' => 0,
                    'hot_score' => 0,
                    'is_blocked' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $topicIds[] = (int) $id;
        }

        // —— Users ——
        $userIds = [];
        $usernames = [];
        $batch = [];
        for ($i = 1; $i <= $userCount; $i++) {
            $username = sprintf('mass_u%03d', $i);
            $existing = DB::table('users')->where('username', $username)->first();
            if ($existing) {
                $userIds[] = (int) $existing->id;
                $usernames[$existing->id] = $username;
                continue;
            }
            $batch[] = [
                'name' => '压测用户'.$i,
                'username' => $username,
                'email' => $username.'@example.com',
                'email_verified_at' => $now,
                'password' => $password,
                'bio' => 'MassLoad seeder user #'.$i,
                'gender' => ['secret', 'male', 'female'][$i % 3],
                'is_active' => true,
                'created_at' => $now->copy()->subDays($i % 30),
                'updated_at' => $now,
            ];
            if (count($batch) >= 50) {
                DB::table('users')->insert($batch);
                $batch = [];
            }
        }
        if ($batch) {
            DB::table('users')->insert($batch);
        }
        $rows = DB::table('users')->where('username', 'like', 'mass_u%')->orderBy('id')->get(['id', 'username']);
        foreach ($rows as $r) {
            $userIds[] = (int) $r->id;
            $usernames[(int) $r->id] = $r->username;
        }
        $userIds = array_values(array_unique($userIds));
        $this->command?->info('Users ready: '.count($userIds));

        // e2e ids if present
        $e2eIds = DB::table('users')->whereIn('username', ['e2e_a', 'e2e_b', 'e2e_c'])->pluck('id')->map(fn ($id) => (int) $id)->all();

        // —— Follows ——
        $followBatch = [];
        $nUsers = count($userIds);
        for ($i = 0; $i < $nUsers; $i++) {
            $follower = $userIds[$i];
            for ($k = 1; $k <= 12; $k++) {
                $followee = $userIds[($i + $k * 7) % $nUsers];
                if ($follower === $followee) {
                    continue;
                }
                $followBatch[] = [
                    'follower_id' => $follower,
                    'followee_id' => $followee,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (count($followBatch) >= 1000) {
                $this->insertIgnoreFollows($followBatch);
                $followBatch = [];
            }
        }
        // e2e cluster
        foreach ($e2eIds as $a) {
            foreach ($e2eIds as $b) {
                if ($a === $b) {
                    continue;
                }
                $followBatch[] = [
                    'follower_id' => $a,
                    'followee_id' => $b,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (! empty($userIds[0])) {
                $followBatch[] = [
                    'follower_id' => $a,
                    'followee_id' => $userIds[0],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        if ($followBatch) {
            $this->insertIgnoreFollows($followBatch);
        }

        $sampleImages = [
            'https://picsum.photos/seed/playcar1/800/600',
            'https://picsum.photos/seed/playcar2/800/600',
            'https://picsum.photos/seed/playcar3/800/600',
            'https://picsum.photos/seed/playcar4/800/600',
            'https://picsum.photos/seed/playcar5/800/600',
            'https://picsum.photos/seed/playcar6/800/600',
        ];
        $sampleVideos = [
            'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
            'https://www.w3schools.com/html/mov_bbb.mp4',
        ];

        // Skip if already mass-loaded heavily
        $existingMassPosts = (int) DB::table('posts')
            ->whereIn('user_id', array_slice($userIds, 0, min(5, count($userIds))))
            ->count();
        if ($existingMassPosts > $postsPerUser * 3) {
            $this->command?->warn('Likely already mass-loaded posts; skipping post generation. Set MASS_FORCE=1 to force.');
            if (! env('MASS_FORCE')) {
                $this->seedMessages($userIds, $e2eIds, $now);
                $this->command?->info('MassLoad done (skip posts).');

                return;
            }
        }

        $postBatch = [];
        $imageBatch = [];
        $pivotBatch = [];
        $likeBatch = [];
        $commentMeta = []; // for nested after insert
        $postIndex = 0;
        $originalPostIds = []; // collect after flush via content marker

        // We'll insert posts in chunks and track IDs via lastInsertId range
        $allOriginalIds = [];

        for ($ui = 0; $ui < $nUsers; $ui++) {
            $uid = $userIds[$ui];
            $uname = $usernames[$uid] ?? ('u'.$uid);
            for ($p = 0; $p < $postsPerUser; $p++) {
                $postIndex++;
                $topicName = $topicNames[$postIndex % count($topicNames)];
                $topicId = $topicIds[$postIndex % count($topicIds)];
                $mentionIdx = ($ui + 1) % $nUsers;
                $mentionName = $usernames[$userIds[$mentionIdx]] ?? 'mass_u001';
                $mod = $postIndex % 10;
                $type = 'original';
                $content = match (true) {
                    $mod === 0 => "视频路试 #{$topicName}# @{$mentionName} 第{$postIndex}条 #PlayCarBBS#",
                    $mod === 1, $mod === 2 => "图集分享 #{$topicName}# 光线不错 #赛道日# mass#{$postIndex}",
                    $mod === 3 => "求教 #故障灯# #{$topicName}# @{$mentionName}",
                    default => "日常 #{$topicName}# · mass post {$postIndex} by {$uname} #PlayCarBBS#",
                };

                $created = $now->copy()->subHours($postIndex % 72)->subMinutes($postIndex % 60);

                $postBatch[] = [
                    'user_id' => $uid,
                    'content' => $content,
                    'status' => 'published',
                    'type' => $type,
                    'repost_of_id' => null,
                    'root_post_id' => null,
                    'likes_count' => 0,
                    'comments_count' => 0,
                    'reposts_count' => 0,
                    'created_at' => $created,
                    'updated_at' => $created,
                    // temp marker for media plan
                    '_media' => $mod,
                    '_topic' => $topicId,
                    '_uid' => $uid,
                    '_pidx' => $postIndex,
                ];

                if (count($postBatch) >= 200) {
                    $ids = $this->flushPosts($postBatch, $sampleImages, $sampleVideos, $imageBatch, $pivotBatch, $likeBatch, $userIds, $allOriginalIds, $now);
                    $postBatch = [];
                    $this->flushImagesPivotsLikes($imageBatch, $pivotBatch, $likeBatch);
                    $imageBatch = [];
                    $pivotBatch = [];
                    $likeBatch = [];
                    $this->seedCommentsForPosts($ids, $userIds, $now);
                }
            }
        }
        if ($postBatch) {
            $ids = $this->flushPosts($postBatch, $sampleImages, $sampleVideos, $imageBatch, $pivotBatch, $likeBatch, $userIds, $allOriginalIds, $now);
            $this->flushImagesPivotsLikes($imageBatch, $pivotBatch, $likeBatch);
            $this->seedCommentsForPosts($ids, $userIds, $now);
        }

        // Reposts / quotes (~5% of originals, sample)
        $sampleOrigins = array_slice($allOriginalIds, 0, min(500, count($allOriginalIds)));
        $rpBatch = [];
        foreach ($sampleOrigins as $idx => $oid) {
            if ($idx % 2 === 0) {
                continue;
            }
            $uid = $userIds[$idx % $nUsers];
            $rpBatch[] = [
                'user_id' => $uid,
                'content' => null,
                'status' => 'published',
                'type' => 'repost',
                'repost_of_id' => $oid,
                'root_post_id' => $oid,
                'likes_count' => 0,
                'comments_count' => 0,
                'reposts_count' => 0,
                'created_at' => $now->copy()->subMinutes($idx),
                'updated_at' => $now,
            ];
            if ($idx % 5 === 0) {
                $rpBatch[] = [
                    'user_id' => $userIds[($idx + 3) % $nUsers],
                    'content' => '引用一下这个思路 #PlayCarBBS# quote#'.$idx,
                    'status' => 'published',
                    'type' => 'quote',
                    'repost_of_id' => $oid,
                    'root_post_id' => $oid,
                    'likes_count' => 0,
                    'comments_count' => 0,
                    'reposts_count' => 0,
                    'created_at' => $now->copy()->subMinutes($idx + 1),
                    'updated_at' => $now,
                ];
            }
            if (count($rpBatch) >= 200) {
                DB::table('posts')->insert($rpBatch);
                $rpBatch = [];
            }
        }
        if ($rpBatch) {
            DB::table('posts')->insert($rpBatch);
        }

        // Update topic posts_count roughly
        foreach ($topicIds as $tid) {
            $c = DB::table('post_topic')->where('topic_id', $tid)->count();
            DB::table('topics')->where('id', $tid)->update([
                'posts_count' => $c,
                'updated_at' => $now,
            ]);
        }

        $this->seedMessages($userIds, $e2eIds, $now);

        $this->command?->info('Posts total: '.DB::table('posts')->count());
        $this->command?->info('Comments total: '.DB::table('comments')->count());
        $this->command?->info('Likes total: '.DB::table('likes')->count());
        $this->command?->info('MassLoad done.');
    }

    private function insertIgnoreFollows(array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            try {
                DB::table('follows')->insertOrIgnore($chunk);
            } catch (\Throwable $e) {
                foreach ($chunk as $row) {
                    try {
                        DB::table('follows')->insertOrIgnore($row);
                    } catch (\Throwable) {
                    }
                }
            }
        }
    }

    private function flushPosts(
        array &$postBatch,
        array $sampleImages,
        array $sampleVideos,
        array &$imageBatch,
        array &$pivotBatch,
        array &$likeBatch,
        array $userIds,
        array &$allOriginalIds,
        $now
    ): array {
        $clean = [];
        $plans = [];
        foreach ($postBatch as $row) {
            $plans[] = [
                'media' => $row['_media'],
                'topic' => $row['_topic'],
                'uid' => $row['_uid'],
                'pidx' => $row['_pidx'],
            ];
            unset($row['_media'], $row['_topic'], $row['_uid'], $row['_pidx']);
            $clean[] = $row;
        }

        $before = (int) DB::table('posts')->max('id');
        DB::table('posts')->insert($clean);
        $after = (int) DB::table('posts')->max('id');
        $ids = range($before + 1, $after);
        if (count($ids) !== count($plans)) {
            // fallback: last N by id
            $ids = DB::table('posts')->orderByDesc('id')->limit(count($plans))->pluck('id')->reverse()->values()->map(fn ($id) => (int) $id)->all();
        }

        $nUsers = count($userIds);
        foreach ($ids as $i => $pid) {
            $allOriginalIds[] = $pid;
            $plan = $plans[$i];
            $mod = $plan['media'];
            $pivotBatch[] = [
                'post_id' => $pid,
                'topic_id' => $plan['topic'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($mod === 0) {
                $imageBatch[] = [
                    'post_id' => $pid,
                    'path' => $sampleVideos[$pid % count($sampleVideos)],
                    'media_type' => 'video',
                    'sort' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            } elseif ($mod === 1 || $mod === 2) {
                $n = $mod === 1 ? 2 : 1;
                for ($s = 0; $s < $n; $s++) {
                    $imageBatch[] = [
                        'post_id' => $pid,
                        'path' => $sampleImages[($pid + $s) % count($sampleImages)],
                        'media_type' => 'image',
                        'sort' => $s,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            // likes: 2-5 per post
            $lc = 2 + ($pid % 4);
            for ($l = 0; $l < $lc; $l++) {
                $likeBatch[] = [
                    'user_id' => $userIds[($plan['uid'] + $l * 3 + $pid) % $nUsers],
                    'likeable_type' => 'App\\Models\\Post',
                    'likeable_id' => $pid,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('posts')->where('id', $pid)->update(['likes_count' => $lc]);
        }

        return $ids;
    }

    private function flushImagesPivotsLikes(array $imageBatch, array $pivotBatch, array $likeBatch): void
    {
        foreach (array_chunk($imageBatch, 500) as $c) {
            DB::table('post_images')->insert($c);
        }
        foreach (array_chunk($pivotBatch, 500) as $c) {
            try {
                DB::table('post_topic')->insertOrIgnore($c);
            } catch (\Throwable) {
                DB::table('post_topic')->insert($c);
            }
        }
        foreach (array_chunk($likeBatch, 500) as $c) {
            try {
                DB::table('likes')->insertOrIgnore($c);
            } catch (\Throwable) {
            }
        }
    }

    private function seedCommentsForPosts(array $postIds, array $userIds, $now): void
    {
        $nUsers = count($userIds);
        // 根评论批量插入后回填 path/root_id；约 1/3 帖做两级嵌套（insertGetId）
        $roots = [];
        foreach ($postIds as $i => $pid) {
            $roots[] = [
                'post_id' => $pid,
                'user_id' => $userIds[($i + 1) % $nUsers],
                'parent_id' => null,
                'root_id' => null,
                'path' => '',
                'depth' => 0,
                'content' => '顶！mass comment on post '.$pid,
                'status' => 'published',
                'likes_count' => ($i % 5),
                'replies_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($roots, 200) as $chunk) {
            $before = (int) DB::table('comments')->max('id');
            DB::table('comments')->insert($chunk);
            $after = (int) DB::table('comments')->max('id');
            $ids = range($before + 1, $after);
            if (count($ids) !== count($chunk)) {
                $ids = DB::table('comments')->orderByDesc('id')->limit(count($chunk))->pluck('id')->reverse()->values()->all();
            }
            $casesRoot = [];
            $casesPath = [];
            $idList = [];
            foreach ($ids as $cid) {
                $cid = (int) $cid;
                $idList[] = $cid;
                $casesRoot[] = "WHEN {$cid} THEN {$cid}";
                $casesPath[] = "WHEN {$cid} THEN '{$cid}'";
            }
            if ($idList) {
                $in = implode(',', $idList);
                $rootSql = implode(' ', $casesRoot);
                $pathSql = implode(' ', $casesPath);
                DB::update("UPDATE comments SET root_id = CASE id {$rootSql} END, path = CASE id {$pathSql} END WHERE id IN ({$in})");
            }
            // nested on first third of this chunk
            foreach ($ids as $j => $rootId) {
                if ($j % 3 !== 0) {
                    continue;
                }
                $rootId = (int) $rootId;
                $pid = (int) $chunk[$j]['post_id'];
                $c2 = DB::table('comments')->insertGetId([
                    'post_id' => $pid,
                    'user_id' => $userIds[($j + 2) % $nUsers],
                    'parent_id' => $rootId,
                    'root_id' => $rootId,
                    'path' => $rootId.'/0',
                    'depth' => 1,
                    'content' => '楼中楼回复 '.$pid,
                    'status' => 'published',
                    'likes_count' => 0,
                    'replies_count' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('comments')->where('id', $c2)->update(['path' => $rootId.'/'.$c2]);
                $c3 = DB::table('comments')->insertGetId([
                    'post_id' => $pid,
                    'user_id' => $userIds[($j + 3) % $nUsers],
                    'parent_id' => $c2,
                    'root_id' => $rootId,
                    'path' => $rootId.'/'.$c2.'/0',
                    'depth' => 2,
                    'content' => '三级评论 depth=2 post '.$pid,
                    'status' => 'published',
                    'likes_count' => 0,
                    'replies_count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('comments')->where('id', $c3)->update(['path' => $rootId.'/'.$c2.'/'.$c3]);
                DB::table('comments')->where('id', $rootId)->update(['replies_count' => 2]);
                DB::table('posts')->where('id', $pid)->update(['comments_count' => 3]);
            }
        }
        // bulk comments_count=1 for posts that stayed 0
        DB::table('posts')->whereIn('id', $postIds)->where('comments_count', 0)->update(['comments_count' => 1]);
    }

    private function seedMessages(array $userIds, array $e2eIds, $now): void
    {
        $pairs = [];
        if (count($e2eIds) >= 2) {
            $pairs[] = [min($e2eIds[0], $e2eIds[1]), max($e2eIds[0], $e2eIds[1])];
        }
        for ($i = 0; $i < 40 && $i + 1 < count($userIds); $i += 2) {
            $a = $userIds[$i];
            $b = $userIds[$i + 1];
            $pairs[] = [min($a, $b), max($a, $b)];
        }
        foreach ($pairs as $pair) {
            [$low, $high] = $pair;
            $cid = DB::table('conversations')->where('user_low_id', $low)->where('user_high_id', $high)->value('id');
            if (! $cid) {
                $cid = DB::table('conversations')->insertGetId([
                    'user_low_id' => $low,
                    'user_high_id' => $high,
                    'last_message_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $msgs = [];
            for ($m = 0; $m < 8; $m++) {
                $sender = $m % 2 === 0 ? $low : $high;
                $msgs[] = [
                    'conversation_id' => $cid,
                    'sender_id' => $sender,
                    'body' => "mass dm #{$m} between {$low}-{$high}",
                    'read_at' => $m < 6 ? $now : null,
                    'created_at' => $now->copy()->subMinutes(8 - $m),
                    'updated_at' => $now,
                ];
            }
            DB::table('messages')->insert($msgs);
        }
    }
}
