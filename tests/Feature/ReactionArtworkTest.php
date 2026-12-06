<?php

namespace Tests\Feature;

use App\Models\Reaction;

class ReactionArtworkTest extends ForumTestCase
{
    protected function artworkPath(string $file): string
    {
        return public_path('assets/reactions/'.$file);
    }

    public function test_every_reaction_ships_its_own_image_file(): void
    {
        $files = ['like.svg', 'love.svg', 'haha.svg', 'wow.svg', 'sad.svg', 'angry.svg'];

        foreach ($files as $file) {
            $path = $this->artworkPath($file);
            $this->assertFileExists($path, $file.' is missing from the package');

            $svg = file_get_contents($path);
            $this->assertStringStartsWith('<svg', $svg, $file.' is not an SVG document');
            $this->assertStringContainsString('viewBox', $svg, $file.' has no viewBox');
        }
    }

    public function test_the_six_board_reactions_are_the_six_artwork_files(): void
    {
        $titles = Reaction::orderBy('display_order')->pluck('title')->all();

        $this->assertSame(['Like', 'Love', 'Haha', 'Wow', 'Sad', 'Angry'], $titles);
    }

    public function test_the_reaction_menu_uses_the_artwork_files_and_no_text_emoji(): void
    {
        $member = $this->makeUser();
        $thread = $this->createThreadFor($member, ['title' => 'Reaction artwork check']);

        $html = $this->actingAs($member)
            ->get('/threads/'.$thread->id.'/'.$thread->slug)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('/assets/reactions/like.svg', $html);

        foreach (['👍', '❤️', '😂', '😮', '😢', '😡'] as $emoji) {
            $this->assertStringNotContainsString($emoji, $html, 'a text emoji leaked into the interface');
        }
    }

    public function test_the_like_button_is_the_same_artwork_at_its_own_size(): void
    {
        $member = $this->makeUser();
        $thread = $this->createThreadFor($member, ['title' => 'Like button check']);

        $html = $this->actingAs($member)
            ->get('/threads/'.$thread->id.'/'.$thread->slug)
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<img[^>]+src="[^"]*\/assets\/reactions\/like\.svg"[^>]*>/',
            $html
        );
    }
}
