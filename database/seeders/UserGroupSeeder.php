<?php

namespace Database\Seeders;

use App\Models\PermissionEntry;
use App\Models\UserGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserGroupSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('user_groups')->insert([
            ['id' => 1, 'title' => 'Guests', 'user_title' => 'Guest', 'banner_text' => null, 'banner_class' => 'userBanner--muted', 'username_css' => 'color: #8e8e93;', 'display_style_priority' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'title' => 'Registered', 'user_title' => 'Member', 'banner_text' => null, 'banner_class' => 'userBanner--default', 'username_css' => null, 'display_style_priority' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'title' => 'Administrative', 'user_title' => 'Administrator', 'banner_text' => 'Administrator', 'banner_class' => 'userBanner--admin', 'username_css' => 'color: #ff3b30; font-weight: 600;', 'display_style_priority' => 900, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'title' => 'Moderating', 'user_title' => 'Moderator', 'banner_text' => 'Moderator', 'banner_class' => 'userBanner--mod', 'username_css' => 'color: #34c759; font-weight: 600;', 'display_style_priority' => 800, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Guests may look but not touch.
        $guestDeny = [
            'postThread', 'postReply', 'react', 'uploadAttachments', 'editOwnPost', 'deleteOwnPost',
            'editThreadBySelf', 'reportContent', 'uploadAvatar', 'useSignature', 'editProfile',
            'followMembers', 'startConversation', 'viewOwnWarnings',
        ];
        foreach ($guestDeny as $permissionId) {
            PermissionEntry::create([
                'permission_id' => $permissionId,
                'group_key' => 'user_group',
                'group_value' => 1,
                'permission_value' => 'deny',
            ]);
        }

        // Administrators can do everything.
        foreach (\App\Services\PermissionDefinitions::all() as $group) {
            foreach ($group['permissions'] as $permissionId => $definition) {
                PermissionEntry::create([
                    'permission_id' => $permissionId,
                    'group_key' => 'user_group',
                    'group_value' => 3,
                    'permission_value' => 'allow',
                ]);
            }
        }
        foreach (['floodInterval' => 0, 'maxAttachments' => 20, 'maxAttachmentSizeKb' => 20480, 'maxConversationRecipients' => 20] as $permissionId => $value) {
            PermissionEntry::updateOrCreate(
                ['permission_id' => $permissionId, 'group_key' => 'user_group', 'group_value' => 3],
                ['permission_value' => 'use_int', 'int_value' => $value]
            );
        }

        // Moderators get the moderation toolbox.
        $modAllow = [
            'editAnyPost', 'deleteAnyPost', 'editAnyThread', 'manageAnyThread', 'lockThread', 'stickThread',
            'approveUnapprove', 'viewModerated', 'viewDeleted', 'warn', 'viewReportCenter', 'viewIps',
            'bypassFlood', 'spamClean',
        ];
        foreach ($modAllow as $permissionId) {
            PermissionEntry::create([
                'permission_id' => $permissionId,
                'group_key' => 'user_group',
                'group_value' => 4,
                'permission_value' => 'allow',
            ]);
        }
    }
}
