<?php

namespace Database\Seeders;

use App\Models\Node;
use App\Models\ThreadPrefix;
use Illuminate\Database\Seeder;

class NodeSeeder extends Seeder
{
    public function run(): void
    {
        $main = Node::create([
            'parent_id' => null,
            'node_type' => 'category',
            'title' => 'Main',
            'display_order' => 1,
        ]);

        $general = Node::create([
            'parent_id' => $main->id,
            'node_type' => 'forum',
            'title' => 'General Discussion',
            'description' => 'Talk about anything that does not fit elsewhere.',
            'display_order' => 1,
        ]);

        Node::create([
            'parent_id' => $main->id,
            'node_type' => 'forum',
            'title' => 'Introductions',
            'description' => 'New here? Say hello and tell us about yourself.',
            'display_order' => 2,
        ]);

        $staff = Node::create([
            'parent_id' => null,
            'node_type' => 'category',
            'title' => 'Staff',
            'display_order' => 2,
        ]);

        $staffRoom = Node::create([
            'parent_id' => $staff->id,
            'node_type' => 'forum',
            'title' => 'Staff Room',
            'description' => 'Private discussion area for the team.',
            'display_order' => 1,
            'private_node' => true,
        ]);

        foreach ([3, 4] as $groupId) {
            \App\Models\NodePermissionEntry::create([
                "node_id" => $staffRoom->id,
                "permission_id" => "viewNode",
                "group_key" => "user_group",
                "group_value" => $groupId,
                "permission_value" => "allow",
            ]);
        }

        $question = ThreadPrefix::create(['title' => 'Question', 'css_class' => 'label--blue', 'display_order' => 1]);
        $solved = ThreadPrefix::create(['title' => 'Solved', 'css_class' => 'label--green', 'display_order' => 2]);
        ThreadPrefix::create(['title' => 'Announcement', 'css_class' => 'label--red', 'display_order' => 3]);

        $general->prefixes()->sync([$question->id, $solved->id]);
    }
}
