<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 为业务表补充 MySQL TABLE COMMENT（文档见 docs/data/schema.md）。
 * SQLite 等驱动跳过。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        $comments = [
            'users' => 'C端会员表：SPA/API/Sanctum；与admin_users分表，不参与后台RBAC',
            'password_reset_tokens' => '密码重置令牌（Laravel）',
            'sessions' => 'Web会话；Filament后台登录态依赖此表（session驱动时）',
            'personal_access_tokens' => 'Sanctum个人访问令牌：C端API Bearer认证',
            'cache' => '应用缓存数据',
            'cache_locks' => '缓存锁',
            'jobs' => '队列任务',
            'job_batches' => '队列批处理',
            'failed_jobs' => '失败队列任务',
            'roles' => 'RBAC角色定义（如super_admin）',
            'permissions' => 'RBAC权限点（如dashboard.view、posts.update）',
            'admin_users' => '后台运营账号：Filament登录与RBAC主体',
            'admin_user_role' => '运营账号-角色',
            'permission_role' => '角色-权限包',
            'posts' => '动态/微博：原创、转发、引用',
            'post_images' => '帖子图片，path为本地路径或七牛key',
            'follows' => '用户关注关系 follower→followee',
            'likes' => '多态点赞（帖子/评论）',
            'comments' => '评论无限嵌套：parent/root/path/depth',
            'topics' => '话题（#话题#）',
            'post_topic' => '帖子与话题多对多',
            'conversations' => '双人私信会话（user_low/high规范化）',
            'messages' => '私信消息',
            'notifications' => '站内通知（Laravel database channel）',
        ];

        foreach ($comments as $table => $comment) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $safeTable = str_replace('`', '``', $table);
            $safeComment = str_replace("'", "''", $comment);
            DB::statement("ALTER TABLE `{$safeTable}` COMMENT = '{$safeComment}'");
        }

        // 关键列注释（users）
        if (Schema::hasTable('users')) {
            $this->mysqlColumnComment('users', 'id', '用户主键；全站user_id引用');
            $this->mysqlColumnComment('users', 'name', '显示昵称');
            $this->mysqlColumnComment('users', 'username', '唯一用户名/@提及/公开主页路径');
            $this->mysqlColumnComment('users', 'email', '邮箱，注册必填，可登录');
            $this->mysqlColumnComment('users', 'password', '密码哈希；仅C端');
            $this->mysqlColumnComment('users', 'avatar_path', '头像路径或七牛key');
            $this->mysqlColumnComment('users', 'bio', '个人简介');
            $this->mysqlColumnComment('users', 'is_active', '是否启用；禁用后禁止登录');
        }

        if (Schema::hasTable('admin_users')) {
            $this->mysqlColumnComment('admin_users', 'id', '运营账号主键');
            $this->mysqlColumnComment('admin_users', 'name', '显示名');
            $this->mysqlColumnComment('admin_users', 'username', '后台用户名');
            $this->mysqlColumnComment('admin_users', 'email', '登录邮箱');
            $this->mysqlColumnComment('admin_users', 'password', '密码哈希；仅后台');
            $this->mysqlColumnComment('admin_users', 'is_active', '是否启用；禁用后禁止进后台');
        }
    }

    public function down(): void
    {
        // 注释回滚无必要
    }

    private function mysqlColumnComment(string $table, string $column, string $comment): void
    {
        if (! Schema::hasColumn($table, $column)) {
            return;
        }

        $row = DB::selectOne(
            'SELECT COLUMN_TYPE AS column_type, IS_NULLABLE AS is_nullable, COLUMN_DEFAULT AS column_default, EXTRA AS extra
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        if ($row === null) {
            return;
        }

        $type = $row->column_type;
        $null = strtoupper((string) $row->is_nullable) === 'YES' ? 'NULL' : 'NOT NULL';
        $extra = trim((string) $row->extra);
        $defaultSql = '';
        if ($row->column_default !== null) {
            $defaultSql = ' DEFAULT '.$this->formatDefault($row->column_default, $type);
        } elseif (strtoupper((string) $row->is_nullable) === 'YES' && ! str_contains(strtolower($extra), 'auto_increment')) {
            $defaultSql = ' DEFAULT NULL';
        }

        $safeTable = str_replace('`', '``', $table);
        $safeColumn = str_replace('`', '``', $column);
        $safeComment = str_replace("'", "''", $comment);
        $extraSql = $extra !== '' ? ' '.$extra : '';

        DB::statement(
            "ALTER TABLE `{$safeTable}` MODIFY COLUMN `{$safeColumn}` {$type} {$null}{$defaultSql}{$extraSql} COMMENT '{$safeComment}'"
        );
    }

    private function formatDefault(mixed $default, string $type): string
    {
        if (is_numeric($default) && ! preg_match('/char|text|enum|set|date|time|binary|blob/i', $type)) {
            return (string) $default;
        }

        $d = (string) $default;
        if (in_array(strtoupper($d), ['CURRENT_TIMESTAMP', 'CURRENT_TIMESTAMP()', 'NULL'], true)) {
            return strtoupper($d) === 'NULL' ? 'NULL' : $d;
        }

        return "'".str_replace("'", "''", $d)."'";
    }
};
