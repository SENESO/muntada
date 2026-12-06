<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nodes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('node_type', 20); // category, forum, link
            $table->string('title', 150);
            $table->string('slug', 180)->default('');
            $table->text('description')->nullable();
            $table->string('link_url', 255)->nullable();
            $table->unsignedInteger('display_order')->default(1);
            $table->unsignedSmallInteger('depth')->default(0);
            $table->boolean('private_node')->default(false);
            $table->boolean('moderate_threads')->default(false);
            $table->boolean('moderate_posts')->default(false);
            $table->unsignedInteger('thread_count')->default(0);
            $table->unsignedInteger('message_count')->default(0);
            $table->unsignedBigInteger('last_thread_id')->nullable();
            $table->string('last_thread_title', 150)->nullable();
            $table->timestamp('last_post_at')->nullable();
            $table->unsignedBigInteger('last_post_user_id')->nullable();
            $table->string('last_post_username', 50)->nullable();
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('nodes')->cascadeOnDelete();
            $table->index(['parent_id', 'display_order']);
        });

        Schema::create('thread_prefixes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->string('css_class', 80)->default('label--primary');
            $table->unsignedInteger('display_order')->default(1);
            $table->timestamps();
        });

        Schema::create('node_prefix', function (Blueprint $table) {
            $table->unsignedBigInteger('node_id');
            $table->unsignedBigInteger('prefix_id');
            $table->primary(['node_id', 'prefix_id']);
            $table->foreign('node_id')->references('id')->on('nodes')->cascadeOnDelete();
            $table->foreign('prefix_id')->references('id')->on('thread_prefixes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('node_prefix');
        Schema::dropIfExists('thread_prefixes');
        Schema::dropIfExists('nodes');
    }
};
