<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_groups', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->string('user_title', 100)->nullable();
            $table->string('banner_text', 100)->nullable();
            $table->string('banner_class', 50)->default('userBanner--default');
            $table->string('username_css', 150)->nullable();
            $table->unsignedSmallInteger('display_style_priority')->default(0);
            $table->timestamps();
        });

        Schema::create('user_group_user', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('user_group_id');
            $table->primary(['user_id', 'user_group_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('user_group_id')->references('id')->on('user_groups')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('primary_group_id')->nullable()->after('is_banned');
            $table->foreign('primary_group_id')->references('id')->on('user_groups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['primary_group_id']);
            $table->dropColumn('primary_group_id');
        });
        Schema::dropIfExists('user_group_user');
        Schema::dropIfExists('user_groups');
    }
};
