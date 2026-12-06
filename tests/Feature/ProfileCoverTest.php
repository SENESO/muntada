<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProfileCoverTest extends ForumTestCase
{
    public function test_a_member_can_upload_a_profile_cover(): void
    {
        Storage::fake('local');
        $member = $this->makeUser(['username' => 'cover_member']);

        $this->actingAs($member)
            ->post('/account/cover', ['cover' => UploadedFile::fake()->image('banner.jpg', 1600, 400)])
            ->assertRedirect();

        $member->refresh();
        $this->assertSame('covers/'.$member->id.'.jpg', $member->cover_path);
        Storage::disk('local')->assertExists($member->cover_path);
    }

    public function test_a_cover_shows_on_the_profile_header(): void
    {
        Storage::fake('local');
        $member = $this->makeUser(['username' => 'covered_member']);

        $this->actingAs($member)
            ->post('/account/cover', ['cover' => UploadedFile::fake()->image('banner.jpg', 1600, 400)]);

        $this->get('/members/'.$member->id.'/covered_member')
            ->assertOk()
            ->assertSee('has-cover', false);
    }

    public function test_a_cover_is_served_from_private_storage(): void
    {
        Storage::fake('local');
        $member = $this->makeUser();
        Storage::disk('local')->put('covers/'.$member->id.'.jpg', 'fake-jpeg-bytes');
        $member->update(['cover_path' => 'covers/'.$member->id.'.jpg']);

        $this->get('/covers/'.$member->id)->assertOk();
    }

    public function test_a_member_without_a_cover_has_no_cover_image(): void
    {
        $member = $this->makeUser();

        $this->get('/covers/'.$member->id)->assertNotFound();
    }

    public function test_a_non_image_upload_is_rejected(): void
    {
        Storage::fake('local');
        $member = $this->makeUser();

        $this->actingAs($member)
            ->post('/account/cover', ['cover' => UploadedFile::fake()->create('notes.pdf', 20)])
            ->assertSessionHasErrors('cover');

        $this->assertNull($member->fresh()->cover_path);
    }

    public function test_a_member_can_remove_their_cover(): void
    {
        Storage::fake('local');
        $member = $this->makeUser();
        Storage::disk('local')->put('covers/'.$member->id.'.jpg', 'fake-jpeg-bytes');
        $member->update(['cover_path' => 'covers/'.$member->id.'.jpg']);

        $this->actingAs($member)->delete('/account/cover')->assertRedirect();

        $this->assertNull($member->fresh()->cover_path);
        Storage::disk('local')->assertMissing('covers/'.$member->id.'.jpg');
    }

    public function test_a_guest_cannot_upload_a_cover(): void
    {
        $this->post('/account/cover', ['cover' => UploadedFile::fake()->image('banner.jpg')])
            ->assertRedirect('/login');
    }
}
