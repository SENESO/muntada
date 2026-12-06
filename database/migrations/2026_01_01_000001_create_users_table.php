<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50)->unique();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('user_state', 30)->default('valid'); // valid, email_confirm, disabled, rejected
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_staff')->default(false);
            $table->boolean('is_banned')->default(false);
            $table->string('avatar_path')->nullable();
            $table->string('custom_title', 100)->nullable();
            $table->text('signature')->nullable();
            $table->text('about')->nullable();
            $table->string('location', 100)->nullable();
            $table->string('website', 150)->nullable();
            $table->unsignedInteger('message_count')->default(0);
            $table->integer('reaction_score')->default(0);
            $table->integer('warning_points')->default(0);
            $table->json('alert_optouts')->nullable();
            $table->boolean('show_online')->default(true);
            $table->string('timezone', 64)->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
