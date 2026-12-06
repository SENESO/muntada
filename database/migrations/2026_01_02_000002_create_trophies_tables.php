<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trophies', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('description', 255)->nullable();
            $table->unsignedInteger('points')->default(0);
            $table->unsignedInteger('min_messages')->default(0);
            $table->unsignedInteger('min_reaction_score')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('trophy_awards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('trophy_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('awarded_at')->nullable();
            $table->timestamps();

            $table->unique(['trophy_id', 'user_id']);
            $table->foreign('trophy_id')->references('id')->on('trophies')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trophy_awards');
        Schema::dropIfExists('trophies');
    }
};
