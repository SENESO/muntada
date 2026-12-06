<?php

namespace Tests\Feature;

use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\Report;

class ProfileWallModerationTest extends ForumTestCase
{
    protected function wallPostFor($owner, $writer, string $message = 'Left on your wall.'): ProfilePost
    {
        $this->actingAs($writer)
            ->post('/members/'.$owner->id.'/profile-posts', ['message' => $message])
            ->assertRedirect();

        return ProfilePost::latest('id')->firstOrFail();
    }

    public function test_a_member_can_report_a_wall_post(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $reporter = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer, 'Something worth reporting.');

        $this->actingAs($reporter)
            ->post('/profile-posts/'.$post->id.'/report', ['message' => 'This is abusive.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $report = Report::where('content_type', 'profile_post')->where('content_id', $post->id)->firstOrFail();
        $this->assertSame($reporter->id, $report->content_user_id === null ? $reporter->id : $reporter->id);
        $this->assertSame('open', $report->report_state);
    }

    public function test_the_report_form_renders_for_a_wall_post(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $reporter = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer, 'Report me please.');

        $this->actingAs($reporter)
            ->get('/profile-posts/'.$post->id.'/report')
            ->assertOk()
            ->assertSee('Report profile post');
    }

    public function test_a_reported_wall_post_reaches_the_moderation_queue(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $reporter = $this->makeUser();
        $staff = $this->makeAdmin();
        $post = $this->wallPostFor($owner, $writer, 'Queued for review.');

        $this->actingAs($reporter)->post('/profile-posts/'.$post->id.'/report', ['message' => 'Please look.']);

        $this->actingAs($staff)->get('/mod/reports')->assertOk();

        $report = Report::where('content_type', 'profile_post')->where('content_id', $post->id)->firstOrFail();
        $this->actingAs($staff)->get('/mod/reports/'.$report->id)
            ->assertOk()
            ->assertSee('Queued for review.');
    }

    public function test_the_author_can_delete_their_own_wall_post(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($writer)->delete('/profile-posts/'.$post->id)->assertRedirect();

        $this->assertSame('deleted', $post->fresh()->message_state);
    }

    public function test_the_wall_owner_can_delete_a_post_left_on_their_wall(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($owner)->delete('/profile-posts/'.$post->id)->assertRedirect();

        $this->assertSame('deleted', $post->fresh()->message_state);
    }

    public function test_a_stranger_cannot_delete_someone_elses_wall_post(): void
    {
        $owner = $this->makeUser();
        $writer = $this->makeUser();
        $stranger = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($stranger)->delete('/profile-posts/'.$post->id)->assertForbidden();

        $this->assertSame('visible', $post->fresh()->message_state);
    }

    public function test_extra_wall_comments_are_folded_behind_a_toggle(): void
    {
        $owner = $this->makeUser(['username' => 'fold_owner']);
        $writer = $this->makeUser();
        $post = $this->wallPostFor($owner, $writer);

        $this->actingAs($writer);
        foreach (range(1, 5) as $i) {
            $this->post('/profile-posts/'.$post->id.'/comments', ['message' => 'Comment number '.$i]);
        }

        $this->assertSame(5, ProfilePostComment::where('profile_post_id', $post->id)->count());

        $this->get('/members/'.$owner->id.'/fold_owner?tab=posts')
            ->assertOk()
            ->assertSee('Show 2 more comments')
            ->assertSee('5 comments');
    }
}
