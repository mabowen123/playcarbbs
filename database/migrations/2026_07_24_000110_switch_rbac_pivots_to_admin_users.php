<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 清理旧版「users 共用 RBAC」残留表，并保证 admin_user_role 存在。
 * 不再保留：role_user / permission_user / admin_user_permission（直接授权本期不做）。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('permission_user');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('admin_user_permission');

        if (! Schema::hasTable('admin_user_role')) {
            Schema::create('admin_user_role', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_user_id')->constrained('admin_users')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['admin_user_id', 'role_id']);
            });
        }
    }

    public function down(): void
    {
        // 不回建已废弃的 role_user / permission_user / admin_user_permission
    }
};
