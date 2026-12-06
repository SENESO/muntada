<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReactionSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('reactions')->insert([
            ['title' => 'Like', 'emoji' => '👍', 'color' => '#0a84ff', 'score' => 1, 'active' => true, 'display_order' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Love', 'emoji' => '❤️', 'color' => '#ff2d55', 'score' => 1, 'active' => true, 'display_order' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Haha', 'emoji' => '😂', 'color' => '#ffcc00', 'score' => 1, 'active' => true, 'display_order' => 3, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Wow', 'emoji' => '😮', 'color' => '#ff9500', 'score' => 1, 'active' => true, 'display_order' => 4, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Sad', 'emoji' => '😢', 'color' => '#5e5ce6', 'score' => 1, 'active' => true, 'display_order' => 5, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Angry', 'emoji' => '😠', 'color' => '#ff3b30', 'score' => 1, 'active' => true, 'display_order' => 6, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('warning_definitions')->insert([
            ['title' => 'Inappropriate language', 'points_default' => 1, 'expiry_days' => 30, 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Personal attack', 'points_default' => 2, 'expiry_days' => 60, 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Spam or advertising', 'points_default' => 3, 'expiry_days' => 90, 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
