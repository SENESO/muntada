<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_entries', function (Blueprint $table) {
            $table->id();
            $table->string('permission_id', 60);
            $table->string('group_key', 20); // user_group, user
            $table->unsignedBigInteger('group_value'); // group id or user id
            $table->string('permission_value', 10); // allow, deny, never, use_int, unset
            $table->integer('int_value')->nullable();
            $table->timestamps();

            $table->unique(['permission_id', 'group_key', 'group_value'], 'perm_entry_unique');
        });

        Schema::create('node_permission_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('node_id');
            $table->string('permission_id', 60);
            $table->string('group_key', 20);
            $table->unsignedBigInteger('group_value');
            $table->string('permission_value', 10); // allow, deny, never, use_int, inherit
            $table->integer('int_value')->nullable();
            $table->timestamps();

            $table->unique(['node_id', 'permission_id', 'group_key', 'group_value'], 'node_perm_entry_unique');
            $table->foreign('node_id')->references('id')->on('nodes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('node_permission_entries');
        Schema::dropIfExists('permission_entries');
    }
};
