<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->unsignedInteger('reply_count')->default(0);
            $table->unsignedBigInteger('first_message_id')->nullable();
            $table->unsignedBigInteger('last_message_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->unsignedBigInteger('last_message_user_id')->nullable();
            $table->string('last_message_username', 50)->nullable();
            $table->boolean('open_invite')->default(false);
            $table->timestamps();
        });

        Schema::create('conversation_recipients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('user_id');
            $table->string('recipient_state', 20)->default('active'); // active, deleted, deleted_ignored
            $table->boolean('is_starred')->default(false);
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id'], 'conv_recipient_unique');
            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('conversation_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('user_id');
            $table->string('username', 50);
            $table->text('message');
            $table->unsignedSmallInteger('attach_count')->default(0);
            $table->timestamps();

            $table->foreign('conversation_id')->references('id')->on('conversations')->cascadeOnDelete();
            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('from_user_id')->nullable();
            $table->string('from_username', 50)->nullable();
            $table->string('content_type', 40);
            $table->unsignedBigInteger('content_id');
            $table->string('action', 60);
            $table->json('extra')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversation_recipients');
        Schema::dropIfExists('conversations');
    }
};
