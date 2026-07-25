<?php

namespace App\Enums\User;

use App\Enums\Concerns\HasEnumExtras;

/**
 * 用户性别 users.gender
 */
enum Gender: string
{
    use HasEnumExtras;

    case Secret = 'secret';
    case Male = 'male';
    case Female = 'female';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Secret => '保密',
            self::Male => '男',
            self::Female => '女',
            self::Other => '其他',
        };
    }
}
