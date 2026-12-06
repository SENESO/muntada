<?php

namespace Tests\Feature;

class ReactionMenuLayoutTest extends ForumTestCase
{
    protected function stylesheet(): string
    {
        return file_get_contents(public_path('assets/css/app.css'));
    }

    public function test_the_wall_reaction_menu_anchors_to_the_end_of_the_action_row(): void
    {
        $css = $this->stylesheet();

        $this->assertMatchesRegularExpression(
            '/\.memberRow-main \.reactionMenu \{[^}]*left: auto; right: 0;/s',
            $css,
            'the desktop menu must anchor to the end of the action row, not to the Like button'
        );
        $this->assertMatchesRegularExpression(
            '/\.memberRow-main \.reactionMenu \{[^}]*top: 50%;/s',
            $css,
            'the menu is vertically centred on the action row'
        );
        $this->assertMatchesRegularExpression(
            '/\.memberRow-main \.message-reactions \{ position: relative; \}/',
            $css,
            'the action row is the positioning context'
        );

        $this->assertDoesNotMatchRegularExpression(
            '/\.memberRow-main \.reactionMenu \{[^}]*left: calc\(100% \+ 6px\)/s',
            $css,
            'the menu must not sit inline beside the Like button, where it covers the action labels'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\.memberRow-main \.reactionMenu \{[^}]*bottom: calc\(100% \+ 8px\)/s',
            $css,
            'the menu must not open upward over the message text'
        );
    }

    public function test_the_reaction_menu_floats_above_the_page_content(): void
    {
        $this->assertMatchesRegularExpression('/\.reactionMenu \{[^}]*position: absolute/s', $this->stylesheet());
        $this->assertMatchesRegularExpression('/\.reactionMenu \{[^}]*z-index: 40/s', $this->stylesheet());
    }

    public function test_small_screens_keep_the_menu_in_the_flow(): void
    {
        $css = $this->stylesheet();

        $this->assertMatchesRegularExpression(
            '/@media \(max-width: 900px\)[\s\S]*?\.memberRow-main \.reactionMenu \{ position: static;/',
            $css,
            'at phone widths the menu sits in the row instead of floating over the actions below it'
        );
    }
}
