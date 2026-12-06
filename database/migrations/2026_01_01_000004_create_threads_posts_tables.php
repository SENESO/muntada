<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('threads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('node_id');
            $table->unsignedBigInteger('prefix_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->string('title', 150);
            $table->string('slug', 180)->default('');
            $table->string('discussion_state', 20)->default('visible'); // visible, moderated, deleted
            $table->boolean('discussion_open')->default(true);
            $table->boolean('sticky')->default(false);
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedInteger('reply_count')->default(0);
            $table->unsignedBigInteger('first_post_id')->nullable();
            $table->unsignedBigInteger('last_post_id')->nullable();
            $table->timestamp('last_post_at')->nullable();
            $table->unsignedBigInteger('last_post_user_id')->nullable();
            $table->string('last_post_username', 50)->nullable();
            $table->timestamps();

            $table->foreign('node_id')->references('id')->on('nodes')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users');
            $table->index(['node_id', 'discussion_state', 'sticky', 'last_post_at'], 'threads_listing_index');
            $table->fullText('title');
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('thread_id');
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->unsignedInteger('position')->default(0);
            $table->mediumText('message');
            $table->string('message_state', 20)->default('visible');
            $table->unsignedSmallInteger('attach_count')->default(0);
            $table->integer('reaction_count')->default(0);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('last_edited_at')->nullable();
            $table->unsignedBigInteger('last_edit_user_id')->nullable();
            $table->timestamps();

            $table->foreign('thread_id')->references('id')->on('threads')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users');
            $table->index(['thread_id', 'message_state', 'position'], 'posts_listing_index');
            $table->fullText('message');
        });

        Schema::create('post_edits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->mediumText('old_message');
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('posts')->cascadeOnDelete();
        });

        Schema::create('thread_redirects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('thread_id');
            $table->unsignedBigInteger('node_id');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('thread_id')->references('id')->on('threads')->cascadeOnDelete();
            $table->foreign('node_id')->references('id')->on('nodes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thread_redirects');
        Schema::dropIfExists('post_edits');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('threads');
    }
};
