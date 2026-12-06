<?php

namespace Tests\Feature;

use App\Models\ProfilePost;
use App\Models\ProfilePostComment;

class ProfileEditingTest extends ForumTestCase
{
    protected function wallPostFor($owner, $writer, string $message = 'Original words.'): ProfilePost
    {
        $this->actingAs($writer)
            ->post('/members/'.$owner->id.'/profile-posts', ['message' => $message])
            ->assertRedirect();

        return ProfilePost::latest('id')->firstOrFail();
    }

    public function test_the_author_can_edit_their_wall_post(): void
    {
        $owner = $this->makeUser(['username' => 'edit_owner']);
        $writer = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer, 'First draft.');

        $this->actingAs($writer)
            ->put('/profile-posts/'.$post->id, ['message' => 'Second draft.'])
            ->assertRedirect();

        $post->refresh();
        $this->assertSame('Second draft.', $post->message);
        $this->assertNotNull($post->edited_at);

        $this->get('/members/'.$owner->id.'/edit_owner?tab=posts')
            ->assertOk()
            ->assertSee('Second draft.')
            ->assertSee('edited');
    }

    public function test_a_stranger_cannot_edit_someone_elses_wall_post(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $stranger = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($stranger)
            ->put('/profile-posts/'.$post->id, ['message' => 'Hijacked.'])
            ->assertForbidden();

        $this->assertSame('Original words.', $post->fresh()->message);
    }

    public function test_a_moderator_with_the_permission_can_edit_any_wall_post(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $staff = $this->makeAdmin();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($staff)
            ->put('/profile-posts/'.$post->id, ['message' => 'Edited by staff.'])
            ->assertRedirect();

        $this->assertSame('Edited by staff.', $post->fresh()->message);
    }

    public function test_the_author_can_edit_a_wall_comment(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($writer)
            ->post('/profile-posts/'.$post->id.'/comments', ['message' => 'Comment draft.'])
            ->assertRedirect();

        $comment = ProfilePostComment::latest('id')->firstOrFail();

        $this->actingAs($writer)
            ->put('/profile-post-comments/'.$comment->id, ['message' => 'Comment, corrected.'])
            ->assertRedirect();

        $comment->refresh();
        $this->assertSame('Comment, corrected.', $comment->message);
        $this->assertNotNull($comment->edited_at);
    }

    public function test_latest_activity_links_to_the_content_it_came_from(): void
    {
        $owner = $this->makeUser(['username' => 'activity_owner']);
        $writer = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);
        $thread = $this->createThreadFor($writer, ['title' => 'A thread in the activity feed']);

        $this->get('/members/'.$writer->id.'/'.$writer->username)
            ->assertOk()
            ->assertSee('profile-post-'.$post->id, false)
            ->assertSee('/posts/'.$this->firstPostOf($thread)->id, false);

        $this->get('/members/'.$owner->id.'/activity_owner?tab=posts')
            ->assertOk()
            ->assertSee('id="profile-post-'.$post->id.'"', false);
    }
}
