<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 100);
            $table->string('email', 190);
            $table->string('subject', 120);
            $table->text('message');
            $table->string('ip_address', 45)->nullable();
            $table->boolean('handled')->default(false);
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['handled', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
