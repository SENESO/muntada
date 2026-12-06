<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_posts', function (Blueprint $table) {
            $table->unsignedInteger('reaction_count')->default(0)->after('comment_count');
        });

        Schema::table('profile_post_comments', function (Blueprint $table) {
            $table->unsignedInteger('reaction_count')->default(0)->after('message_state');
        });
    }

    public function down(): void
    {
        Schema::table('profile_posts', function (Blueprint $table) {
            $table->dropColumn('reaction_count');
        });

        Schema::table('profile_post_comments', function (Blueprint $table) {
            $table->dropColumn('reaction_count');
        });
    }
};
