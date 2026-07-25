<?php

namespace App\Support;

use App\Models\Topic;
use App\Models\User;

class ContentParser
{
    /**
     * @return array{topics: list<Topic>, mentions: list<User>, topic_names: list<string>, usernames: list<string>}
     */
    public function parse(?string $content): array
    {
        $content = (string) $content;
        $topicNames = [];
        if (preg_match_all('/#([^#\s][^#]{0,48}[^#\s]|[^#\s])#/u', $content, $m)) {
            foreach ($m[1] as $name) {
                $name = trim($name);
                if ($name !== '') {
                    $topicNames[] = $name;
                }
            }
        }
        $topicNames = array_values(array_unique($topicNames));

        $usernames = [];
        if (preg_match_all('/@([A-Za-z0-9_]{3,30})/', $content, $m2)) {
            $usernames = array_values(array_unique($m2[1]));
        }

        $topics = [];
        foreach ($topicNames as $name) {
            $topic = Topic::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => Topic::uniqueSlugFor($name)]
            );
            if (! $topic->is_blocked) {
                $topics[] = $topic;
            }
        }

        $mentions = $usernames === []
            ? collect()
            : User::query()->whereIn('username', $usernames)->where('is_active', true)->get();

        return [
            'topics' => $topics,
            'mentions' => $mentions->all(),
            'topic_names' => $topicNames,
            'usernames' => $usernames,
        ];
    }
}
