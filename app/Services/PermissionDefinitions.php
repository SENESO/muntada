<?php

namespace App\Services;

/**
 * Catalog of every permission in the system. Entries are grouped for display
 * in the admin permission grids. Types: "flag" (allow/deny/never) and "int"
 * (numeric, highest wins). Node-scoped permissions may be overridden per node.
 */
class PermissionDefinitions
{
    public static function all(): array
    {
        return [
            'general' => [
                'label' => 'General permissions',
                'permissions' => [
                    'view' => ['type' => 'flag', 'default' => true, 'label' => 'View board'],
                    'viewProfiles' => ['type' => 'flag', 'default' => true, 'label' => 'View member profiles'],
                    'viewMemberLists' => ['type' => 'flag', 'default' => true, 'label' => 'View member lists'],
                    'search' => ['type' => 'flag', 'default' => true, 'label' => 'Search'],
                    'reportContent' => ['type' => 'flag', 'default' => true, 'label' => 'Report content'],
                    'followMembers' => ['type' => 'flag', 'default' => true, 'label' => 'Follow members'],
                    'uploadAvatar' => ['type' => 'flag', 'default' => true, 'label' => 'Upload an avatar'],
                    'useSignature' => ['type' => 'flag', 'default' => true, 'label' => 'Use a signature'],
                    'editProfile' => ['type' => 'flag', 'default' => true, 'label' => 'Edit own profile'],
                    'viewOwnWarnings' => ['type' => 'flag', 'default' => true, 'label' => 'View own warnings'],
                    'bypassFlood' => ['type' => 'flag', 'default' => false, 'label' => 'Bypass flood check'],
                    'viewReportCenter' => ['type' => 'flag', 'default' => false, 'label' => 'View report center'],
                    'viewModLog' => ['type' => 'flag', 'default' => false, 'label' => 'View moderator log'],
                    'spamClean' => ['type' => 'flag', 'default' => false, 'label' => 'Use spam cleaner'],
                    'viewIps' => ['type' => 'flag', 'default' => false, 'label' => 'View IP addresses'],
                    'deleteAnyProfilePost' => ['type' => 'flag', 'default' => false, 'label' => 'Delete any profile post or comment'],
                    'editAnyProfilePost' => ['type' => 'flag', 'default' => false, 'label' => 'Edit any profile post or comment'],
                    'floodInterval' => ['type' => 'int', 'default' => 30, 'label' => 'Minimum time between messages (seconds)'],
                ],
            ],
            'conversation' => [
                'label' => 'Conversation permissions',
                'permissions' => [
                    'startConversation' => ['type' => 'flag', 'default' => true, 'label' => 'Start conversations'],
                    'maxConversationRecipients' => ['type' => 'int', 'default' => 5, 'label' => 'Maximum conversation recipients'],
                ],
            ],
            'forum' => [
                'label' => 'Forum permissions (node-scoped)',
                'node' => true,
                'permissions' => [
                    'viewNode' => ['type' => 'flag', 'default' => true, 'label' => 'View node'],
                    'postThread' => ['type' => 'flag', 'default' => true, 'label' => 'Post new thread'],
                    'postReply' => ['type' => 'flag', 'default' => true, 'label' => 'Post replies'],
                    'react' => ['type' => 'flag', 'default' => true, 'label' => 'React to posts'],
                    'uploadAttachments' => ['type' => 'flag', 'default' => true, 'label' => 'Upload attachments'],
                    'editOwnPost' => ['type' => 'flag', 'default' => true, 'label' => 'Edit own posts'],
                    'deleteOwnPost' => ['type' => 'flag', 'default' => true, 'label' => 'Delete own posts'],
                    'editThreadBySelf' => ['type' => 'flag', 'default' => true, 'label' => 'Edit own thread title'],
                    'editAnyPost' => ['type' => 'flag', 'default' => false, 'label' => 'Edit any post'],
                    'deleteAnyPost' => ['type' => 'flag', 'default' => false, 'label' => 'Delete any post'],
                    'editAnyThread' => ['type' => 'flag', 'default' => false, 'label' => 'Edit any thread'],
                    'manageAnyThread' => ['type' => 'flag', 'default' => false, 'label' => 'Move / merge any thread'],
                    'lockThread' => ['type' => 'flag', 'default' => false, 'label' => 'Lock / unlock threads'],
                    'stickThread' => ['type' => 'flag', 'default' => false, 'label' => 'Stick / unstick threads'],
                    'approveUnapprove' => ['type' => 'flag', 'default' => false, 'label' => 'Approve / unapprove content'],
                    'viewModerated' => ['type' => 'flag', 'default' => false, 'label' => 'View moderated content'],
                    'viewDeleted' => ['type' => 'flag', 'default' => false, 'label' => 'View deleted content'],
                    'hardDeleteAnyPost' => ['type' => 'flag', 'default' => false, 'label' => 'Hard-delete any content'],
                    'warn' => ['type' => 'flag', 'default' => false, 'label' => 'Issue warnings'],
                    'maxAttachments' => ['type' => 'int', 'default' => 5, 'label' => 'Maximum attachments per message'],
                    'maxAttachmentSizeKb' => ['type' => 'int', 'default' => 4096, 'label' => 'Maximum attachment size (KB)'],
                ],
            ],
        ];
    }

    public static function get(string $permissionId): ?array
    {
        foreach (static::all() as $group) {
            if (isset($group['permissions'][$permissionId])) {
                return $group['permissions'][$permissionId];
            }
        }

        return null;
    }

    public static function isNodeScoped(string $permissionId): bool
    {
        foreach (static::all() as $group) {
            if (isset($group['permissions'][$permissionId])) {
                return ! empty($group['node']);
            }
        }

        return false;
    }
}
