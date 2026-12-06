<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('content_type', 40);
            $table->unsignedBigInteger('content_id');
            $table->unsignedBigInteger('content_user_id');
            $table->string('content_username', 50);
            $table->unsignedBigInteger('assigned_user_id')->nullable();
            $table->string('report_state', 20)->default('open'); // open, assigned, resolved, rejected
            $table->unsignedInteger('comment_count')->default(0);
            $table->timestamp('last_update_at')->nullable();
            $table->timestamps();

            $table->index(['report_state', 'updated_at']);
        });

        Schema::create('report_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('report_id');
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->text('message');
            $table->string('state_change', 20)->nullable();
            $table->timestamps();

            $table->foreign('report_id')->references('id')->on('reports')->cascadeOnDelete();
        });

        Schema::create('warning_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->smallInteger('points_default')->default(1);
            $table->unsignedInteger('expiry_days')->default(0); // 0 = never expires
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('warnings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('warned_by_user_id');
            $table->unsignedBigInteger('warning_definition_id')->nullable();
            $table->string('title', 100);
            $table->smallInteger('points')->default(0);
            $table->string('content_type', 40)->nullable();
            $table->unsignedBigInteger('content_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_expired')->default(false);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('bans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedBigInteger('banned_by_user_id')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->boolean('triggered')->default(false);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('email_bans', function (Blueprint $table) {
            $table->id();
            $table->string('pattern', 150);
            $table->string('reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('mod_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->string('action', 60);
            $table->string('content_type', 40);
            $table->unsignedBigInteger('content_id');
            $table->string('description', 255);
            $table->timestamps();

            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mod_logs');
        Schema::dropIfExists('email_bans');
        Schema::dropIfExists('bans');
        Schema::dropIfExists('warnings');
        Schema::dropIfExists('warning_definitions');
        Schema::dropIfExists('report_comments');
        Schema::dropIfExists('reports');
    }
};
