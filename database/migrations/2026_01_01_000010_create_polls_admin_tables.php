<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('thread_id')->unique();
            $table->string('question', 150);
            $table->unsignedSmallInteger('max_votes')->default(1);
            $table->boolean('public_votes')->default(false);
            $table->boolean('change_vote')->default(true);
            $table->boolean('closed')->default(false);
            $table->timestamp('closes_at')->nullable();
            $table->unsignedInteger('voter_count')->default(0);
            $table->timestamps();

            $table->foreign('thread_id')->references('id')->on('threads')->cascadeOnDelete();
        });

        Schema::create('poll_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('poll_id');
            $table->string('option_text', 150);
            $table->unsignedInteger('vote_count')->default(0);
            $table->unsignedInteger('display_order')->default(1);
            $table->timestamps();

            $table->foreign('poll_id')->references('id')->on('polls')->cascadeOnDelete();
        });

        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('poll_option_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['poll_option_id', 'user_id'], 'poll_vote_unique');
            $table->foreign('poll_option_id')->references('id')->on('poll_options')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('message');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('display_order')->default(1);
            $table->timestamps();
        });

        Schema::create('options', function (Blueprint $table) {
            $table->string('option_key', 60)->primary();
            $table->json('option_value');
            $table->timestamps();
        });

        Schema::create('daily_stats', function (Blueprint $table) {
            $table->date('stat_date')->primary();
            $table->json('counters');
            $table->timestamps();
        });

        Schema::create('login_throttles', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address', 45);
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();

            $table->index('ip_address');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_throttles');
        Schema::dropIfExists('daily_stats');
        Schema::dropIfExists('options');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');
    }
};
