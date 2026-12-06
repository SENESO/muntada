<?php

namespace Tests\Feature;

use App\Models\ProfilePost;

class ProfilePaginationTest extends ForumTestCase
{
    public function test_a_busy_wall_paginates_and_keeps_the_tab(): void
    {
        $owner = $this->makeUser(['username' => 'busy_owner']);
        $writer = $this->makeUser();

        foreach (range(1, 12) as $i) {
            ProfilePost::create([
                'profile_user_id' => $owner->id,
                'user_id' => $writer->id,
                'username' => $writer->username,
                'message' => 'Wall message number '.$i,
                'message_state' => 'visible',
            ]);
        }

        $page1 = $this->get('/members/'.$owner->id.'/busy_owner?tab=posts')->assertOk()->getContent();
        $this->assertStringContainsString('Wall message number 12', $page1);
        $this->assertStringNotContainsString('Wall message number 1<', $page1);

        $page2 = $this->get('/members/'.$owner->id.'/busy_owner?tab=posts&page=2')->assertOk()->getContent();
        $this->assertStringContainsString('Wall message number 2', $page2);

        // The pager keeps the tab so the second page stays on the wall.
        $this->assertStringContainsString('tab=posts', $page1);
    }

    public function test_the_pager_carries_a_compact_page_status_for_phones(): void
    {
        $owner = $this->makeUser(['username' => 'status_owner']);
        $writer = $this->makeUser();

        foreach (range(1, 12) as $i) {
            ProfilePost::create([
                'profile_user_id' => $owner->id,
                'user_id' => $writer->id,
                'username' => $writer->username,
                'message' => 'Status message '.$i,
                'message_state' => 'visible',
            ]);
        }

        $this->get('/members/'.$owner->id.'/status_owner?tab=posts')
            ->assertOk()
            ->assertSee('pagination-status', false)
            ->assertSee('1 / 2');
    }

    public function test_the_compact_pager_hides_page_numbers_on_phones(): void
    {
        $css = file_get_contents(public_path('assets/css/app.css'));

        $this->assertMatchesRegularExpression(
            '/@media \(max-width: 640px\)[\s\S]*?\.pager \.pagination \.pagination-page \{ display: none; \}/',
            $css,
            'phones show previous, page status and next only'
        );
        $this->assertMatchesRegularExpression(
            '/\.pager \.pagination a, \.pager \.pagination > li > span \{ min-width: 44px; min-height: 44px; \}/',
            $css,
            'tap targets are at least 44px'
        );
    }

    public function test_a_quiet_wall_shows_no_pager(): void
    {
        $owner = $this->makeUser(['username' => 'quiet_owner']);

        $this->get('/members/'.$owner->id.'/quiet_owner?tab=posts')
            ->assertOk()
            ->assertDontSee('page=2', false);
    }
}
