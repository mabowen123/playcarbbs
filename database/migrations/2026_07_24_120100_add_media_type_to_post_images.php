<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('post_images')) {
            return;
        }
        if (Schema::hasColumn('post_images', 'media_type')) {
            return;
        }
        Schema::table('post_images', function (Blueprint $table) {
            $table->string('media_type', 16)->default('image')->after('path')->comment('image|video');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('post_images') || ! Schema::hasColumn('post_images', 'media_type')) {
            return;
        }
        Schema::table('post_images', function (Blueprint $table) {
            $table->dropColumn('media_type');
        });
    }
};
