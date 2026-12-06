<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thread_watch', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('thread_id');
            $table->unsignedBigInteger('user_id');
            $table->boolean('email_notify')->default(false);
            $table->timestamps();

            $table->unique(['thread_id', 'user_id']);
            $table->foreign('thread_id')->references('id')->on('threads')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('node_watch', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('node_id');
            $table->unsignedBigInteger('user_id');
            $table->boolean('email_notify')->default(false);
            $table->boolean('include_children')->default(false);
            $table->timestamps();

            $table->unique(['node_id', 'user_id']);
            $table->foreign('node_id')->references('id')->on('nodes')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('user_follow', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('follow_user_id');
            $table->timestamps();

            $table->unique(['user_id', 'follow_user_id'], 'user_follow_unique');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('user_ignored', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('ignored_user_id');
            $table->timestamps();

            $table->unique(['user_id', 'ignored_user_id'], 'user_ignored_unique');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('profile_posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('profile_user_id');
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->text('message');
            $table->string('message_state', 20)->default('visible');
            $table->unsignedInteger('comment_count')->default(0);
            $table->timestamps();

            $table->index(['profile_user_id', 'created_at']);
        });

        Schema::create('profile_post_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('profile_post_id');
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->text('message');
            $table->string('message_state', 20)->default('visible');
            $table->timestamps();

            $table->foreign('profile_post_id')->references('id')->on('profile_posts')->cascadeOnDelete();
        });

        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('content_type', 40);
            $table->unsignedBigInteger('content_id');
            $table->string('label', 100)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'content_type', 'content_id'], 'bookmark_unique');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('drafts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('content_type', 40);
            $table->string('content_key', 80);
            $table->string('title', 150)->nullable();
            $table->text('message');
            $table->timestamps();

            $table->unique(['user_id', 'content_type', 'content_key'], 'draft_unique');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('tag', 100)->unique();
            $table->unsignedInteger('use_count')->default(0);
            $table->boolean('permanent')->default(false);
            $table->timestamps();
        });

        Schema::create('content_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tag_id');
            $table->string('content_type', 40);
            $table->unsignedBigInteger('content_id');
            $table->timestamps();

            $table->unique(['tag_id', 'content_type', 'content_id'], 'content_tag_unique');
            $table->foreign('tag_id')->references('id')->on('tags')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_tags');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('drafts');
        Schema::dropIfExists('bookmarks');
        Schema::dropIfExists('profile_post_comments');
        Schema::dropIfExists('profile_posts');
        Schema::dropIfExists('user_ignored');
        Schema::dropIfExists('user_follow');
        Schema::dropIfExists('node_watch');
        Schema::dropIfExists('thread_watch');
    }
};
