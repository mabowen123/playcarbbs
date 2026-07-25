<?php

namespace App\Support\Rbac;

/**
 * 后台权限 slug 契约。增删权限时同步 RbacSeeder 与文档 10a。
 */
final class Permissions
{
    public const DASHBOARD_VIEW = 'dashboard.view';

    public const USERS_VIEW = 'users.view';
    public const USERS_UPDATE = 'users.update';
    public const USERS_BAN = 'users.ban';
    public const USERS_ASSIGN_ROLES = 'users.assign_roles';

    public const POSTS_VIEW = 'posts.view';
    public const POSTS_UPDATE = 'posts.update';
    public const POSTS_HIDE = 'posts.hide';
    public const POSTS_DELETE = 'posts.delete';

    public const COMMENTS_VIEW = 'comments.view';
    public const COMMENTS_HIDE = 'comments.hide';
    public const COMMENTS_DELETE = 'comments.delete';

    public const TOPICS_VIEW = 'topics.view';
    public const TOPICS_UPDATE = 'topics.update';
    public const TOPICS_BLOCK = 'topics.block';

    public const MESSAGES_VIEW = 'messages.view';

    public const ROLES_VIEW = 'roles.view';
    public const ROLES_MANAGE = 'roles.manage';

    public const SYSTEM_SETTINGS = 'system.settings';

    /**
     * @return array<int, array{slug: string, name: string, group: string, description?: string}>
     */
    public static function definitions(): array
    {
        return [
            ['slug' => self::DASHBOARD_VIEW, 'name' => '查看控制台', 'group' => 'dashboard'],
            ['slug' => self::USERS_VIEW, 'name' => '查看用户', 'group' => 'users'],
            ['slug' => self::USERS_UPDATE, 'name' => '编辑用户', 'group' => 'users'],
            ['slug' => self::USERS_BAN, 'name' => '启禁用户', 'group' => 'users'],
            ['slug' => self::USERS_ASSIGN_ROLES, 'name' => '分配角色', 'group' => 'users'],
            ['slug' => self::POSTS_VIEW, 'name' => '查看帖子', 'group' => 'posts'],
            ['slug' => self::POSTS_UPDATE, 'name' => '编辑帖子', 'group' => 'posts'],
            ['slug' => self::POSTS_HIDE, 'name' => '隐藏帖子', 'group' => 'posts'],
            ['slug' => self::POSTS_DELETE, 'name' => '删除帖子', 'group' => 'posts'],
            ['slug' => self::COMMENTS_VIEW, 'name' => '查看评论', 'group' => 'comments'],
            ['slug' => self::COMMENTS_HIDE, 'name' => '隐藏评论', 'group' => 'comments'],
            ['slug' => self::COMMENTS_DELETE, 'name' => '删除评论', 'group' => 'comments'],
            ['slug' => self::TOPICS_VIEW, 'name' => '查看话题', 'group' => 'topics'],
            ['slug' => self::TOPICS_UPDATE, 'name' => '编辑话题', 'group' => 'topics'],
            ['slug' => self::TOPICS_BLOCK, 'name' => '拉黑话题', 'group' => 'topics'],
            ['slug' => self::MESSAGES_VIEW, 'name' => '查看私信稽查', 'group' => 'messages'],
            ['slug' => self::ROLES_VIEW, 'name' => '查看角色权限', 'group' => 'roles'],
            ['slug' => self::ROLES_MANAGE, 'name' => '管理角色权限', 'group' => 'roles'],
            ['slug' => self::SYSTEM_SETTINGS, 'name' => '系统设置', 'group' => 'system'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allSlugs(): array
    {
        return array_column(self::definitions(), 'slug');
    }

    /**
     * 预置角色及其权限 slug；super_admin 不在此展开（运行时短路）。
     *
     * @return array<string, array{name: string, permissions: list<string>}>
     */
    public static function roleMatrix(): array
    {
        return [
            'super_admin' => [
                'name' => '超级管理员',
                'permissions' => self::allSlugs(),
            ],
            'admin' => [
                'name' => '管理员',
                'permissions' => array_values(array_diff(self::allSlugs(), [
                    self::ROLES_MANAGE,
                ])),
            ],
            'moderator' => [
                'name' => '审核员',
                'permissions' => [
                    self::DASHBOARD_VIEW,
                    self::USERS_VIEW,
                    self::USERS_BAN,
                    self::POSTS_VIEW,
                    self::POSTS_UPDATE,
                    self::POSTS_HIDE,
                    self::POSTS_DELETE,
                    self::COMMENTS_VIEW,
                    self::COMMENTS_HIDE,
                    self::COMMENTS_DELETE,
                    self::TOPICS_VIEW,
                    self::TOPICS_BLOCK,
                ],
            ],
            'operator' => [
                'name' => '运营',
                'permissions' => [
                    self::DASHBOARD_VIEW,
                    self::USERS_VIEW,
                    self::POSTS_VIEW,
                    self::POSTS_HIDE,
                    self::COMMENTS_VIEW,
                    self::TOPICS_VIEW,
                    self::TOPICS_UPDATE,
                    self::TOPICS_BLOCK,
                ],
            ],
        ];
    }
}
