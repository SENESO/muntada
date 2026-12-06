<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 50);
            $table->string('emoji', 16);
            $table->string('color', 9)->default('#3b82f6');
            $table->smallInteger('score')->default(1);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('display_order')->default(1);
            $table->timestamps();
        });

        Schema::create('content_reactions', function (Blueprint $table) {
            $table->id();
            $table->string('content_type', 40);
            $table->unsignedBigInteger('content_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('reaction_id');
            $table->timestamps();

            $table->unique(['content_type', 'content_id', 'user_id'], 'content_reactions_unique');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('reaction_id')->references('id')->on('reactions')->cascadeOnDelete();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('content_type', 40)->nullable();
            $table->unsignedBigInteger('content_id')->nullable();
            $table->string('temp_hash', 40)->nullable();
            $table->string('filename', 255);
            $table->string('stored_path', 255);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->boolean('is_image')->default(false);
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['content_type', 'content_id']);
            $table->index('temp_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('content_reactions');
        Schema::dropIfExists('reactions');
    }
};
