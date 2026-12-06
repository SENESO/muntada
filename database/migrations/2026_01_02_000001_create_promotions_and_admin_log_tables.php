<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->boolean('is_enabled')->default(true);
            $table->unsignedBigInteger('from_group_id')->nullable(); // null = any group
            $table->unsignedBigInteger('to_group_id');
            $table->unsignedInteger('min_messages')->default(0);
            $table->unsignedInteger('min_reaction_score')->default(0);
            $table->unsignedInteger('min_days_registered')->default(0);
            $table->boolean('require_no_warnings')->default(true);
            $table->unsignedInteger('applied_count')->default(0);
            $table->timestamps();

            $table->foreign('from_group_id')->references('id')->on('user_groups')->nullOnDelete();
            $table->foreign('to_group_id')->references('id')->on('user_groups')->cascadeOnDelete();
        });

        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->string('action', 80);
            $table->string('target_type', 40)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('description', 255);
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_logs');
        Schema::dropIfExists('promotions');
    }
};
