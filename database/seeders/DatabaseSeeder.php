<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserGroupSeeder::class,
            ReactionSeeder::class,
            NodeSeeder::class,
            PageSeeder::class,
        ]);

        $password = env('SEED_ADMIN_PASSWORD');
        if ($password) {
            $admin = User::create([
                'username' => 'admin',
                'email' => env('SEED_ADMIN_EMAIL', 'admin@example.com'),
                'password' => $password,
                'user_state' => 'valid',
                'is_admin' => true,
                'is_staff' => true,
                'primary_group_id' => 2,
                'email_verified_at' => now(),
                'last_activity_at' => now(),
            ]);
            $admin->groups()->sync([3, 4]);
        }
    }
}
