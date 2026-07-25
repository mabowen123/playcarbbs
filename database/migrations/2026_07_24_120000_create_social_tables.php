<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('followee_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['follower_id', 'followee_id']);
            $table->index('followee_id');
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('content')->nullable();
            $table->string('status', 20)->default('published')->index();
            $table->string('type', 20)->default('original')->index();
            $table->foreignId('repost_of_id')->nullable()->constrained('posts')->nullOnDelete();
            $table->foreignId('root_post_id')->nullable()->constrained('posts')->nullOnDelete();
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->unsignedInteger('reposts_count')->default(0);
            $table->timestamps();
            $table->index(['status', 'id']);
            $table->index(['user_id', 'status', 'id']);
        });

        Schema::create('post_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('likeable');
            $table->timestamps();
            $table->unique(['user_id', 'likeable_type', 'likeable_id']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->unsignedBigInteger('root_id')->nullable()->index();
            $table->string('path', 1000)->default('');
            $table->unsignedInteger('depth')->default(0);
            $table->text('content');
            $table->string('status', 20)->default('published');
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('replies_count')->default(0);
            $table->timestamps();
            $table->index(['post_id', 'parent_id', 'id']);
            $table->index(['post_id', 'root_id']);
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->unsignedInteger('posts_count')->default(0);
            $table->unsignedInteger('hot_score')->default(0)->index();
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();
        });

        Schema::create('post_topic', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'topic_id']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_low_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_high_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['user_low_id', 'user_high_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // FULLTEXT (MySQL ngram recommended for Chinese)
        try {
            DB::statement('ALTER TABLE posts ADD FULLTEXT posts_content_fulltext (content) WITH PARSER ngram');
        } catch (Throwable $e) {
            try {
                DB::statement('ALTER TABLE posts ADD FULLTEXT posts_content_fulltext (content)');
            } catch (Throwable $e2) {
                // ignore if engine unsupported
            }
        }

        try {
            DB::statement('ALTER TABLE users ADD FULLTEXT users_search_fulltext (username, name) WITH PARSER ngram');
        } catch (Throwable $e) {
            try {
                DB::statement('ALTER TABLE users ADD FULLTEXT users_search_fulltext (username, name)');
            } catch (Throwable $e2) {
            }
        }

        try {
            DB::statement('ALTER TABLE topics ADD FULLTEXT topics_name_fulltext (name) WITH PARSER ngram');
        } catch (Throwable $e) {
            try {
                DB::statement('ALTER TABLE topics ADD FULLTEXT topics_name_fulltext (name)');
            } catch (Throwable $e2) {
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('post_topic');
        Schema::dropIfExists('topics');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('likes');
        Schema::dropIfExists('post_images');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('follows');
    }
};
