<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use App\Models\Option;
use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Support\Facades\Mail;

class HelpAndContactTest extends ForumTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PageSeeder::class);
    }

    public function test_the_help_index_lists_guides_and_policies(): void
    {
        $this->get('/help')
            ->assertOk()
            ->assertSee('Getting started')
            ->assertSee('House rules')
            ->assertSee('Terms of service')
            ->assertSee('Privacy policy')
            ->assertSee('Contact us');
    }

    public function test_a_help_page_renders_its_markup_as_a_document(): void
    {
        $response = $this->get('/help/rules')->assertOk();

        $response->assertSee('<h2 class="pageBody-heading">Keeping this a good place</h2>', false);
        $response->assertSee('<ul class="bbCodeList">', false);
        $response->assertSee('<li>Be civil. Argue with the point, not the person.</li>', false);
        $response->assertSee('Last updated');
    }

    public function test_every_page_summary_is_its_first_paragraph_and_nothing_else(): void
    {
        foreach (Page::all() as $page) {
            $firstParagraph = null;
            foreach ($page->blocks() as $block) {
                if (! preg_match('/^\[(h|list|quote|code)\]/', $block)) {
                    $firstParagraph = $block;
                    break;
                }
            }

            $this->assertNotNull($firstParagraph, $page->slug.' has no paragraph to summarise');
            $expected = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/\[[^\]]*\]/', ' ', $firstParagraph))));

            $this->assertSame(
                \Illuminate\Support\Str::limit($expected, 400),
                $page->excerpt(400),
                $page->slug.' summary runs past the end of its first paragraph'
            );
        }
    }

    public function test_the_account_security_summary_is_one_sentence(): void
    {
        $page = Page::where('slug', 'account-and-security')->firstOrFail();

        $this->assertSame(
            'Your account page holds your profile, preferences, alerts and security settings.',
            $page->excerpt(400)
        );
    }

    public function test_terms_and_privacy_have_their_own_addresses(): void
    {
        $this->get('/terms')->assertOk()->assertSee('Terms of service')->assertSee('Your content');
        $this->get('/privacy')->assertOk()->assertSee('Privacy policy')->assertSee('Cookies');
    }

    public function test_an_unknown_page_is_a_404(): void
    {
        $this->get('/help/not-a-page')->assertNotFound();
    }

    public function test_the_footer_links_to_help_terms_privacy_and_contact(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertSee(route('help.index'), false);
        $response->assertSee(route('terms'), false);
        $response->assertSee(route('privacy'), false);
        $response->assertSee(route('contact.show'), false);
    }

    public function test_a_guest_can_send_a_contact_message_and_it_is_emailed_and_stored(): void
    {
        Mail::fake();

        $this->post('/contact', [
            'name' => 'Nadia',
            'email' => 'nadia@example.com',
            'subject' => 'Account help',
            'message' => 'I cannot sign in after changing my email address.',
        ])->assertRedirect('/contact')->assertSessionHas('success');

        $message = ContactMessage::firstOrFail();
        $this->assertSame('nadia@example.com', $message->email);
        $this->assertFalse($message->handled);

        Mail::assertSent(ContactMessageMail::class, fn ($mail) => $mail->hasTo(option('contactEmail')));
    }

    public function test_a_signed_in_member_has_the_form_filled_in_for_them(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/contact')
            ->assertOk()
            ->assertSee('value="'.$user->username.'"', false)
            ->assertSee('value="'.$user->email.'"', false);
    }

    public function test_the_contact_form_validates_its_fields(): void
    {
        Mail::fake();

        $this->post('/contact', ['name' => '', 'email' => 'not-an-email', 'subject' => '', 'message' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->assertSame(0, ContactMessage::count());
        Mail::assertNothingSent();
    }

    public function test_the_hidden_field_stops_bots_without_storing_anything(): void
    {
        Mail::fake();

        $this->post('/contact', [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'subject' => 'Something else',
            'message' => 'Buy cheap watches at this address right now.',
            'website' => 'http://spam.example',
        ])->assertRedirect('/contact');

        $this->assertSame(0, ContactMessage::count());
        Mail::assertNothingSent();
    }

    public function test_the_contact_form_can_be_switched_off(): void
    {
        Option::put('contactEnabled', false);

        $this->get('/contact')->assertOk()->assertSee('The contact form is switched off');

        $this->post('/contact', [
            'name' => 'Nadia',
            'email' => 'nadia@example.com',
            'subject' => 'Account help',
            'message' => 'A message long enough to pass validation.',
        ])->assertNotFound();
    }

    public function test_an_admin_can_edit_a_page_and_the_public_page_changes(): void
    {
        $admin = $this->makeAdmin();
        $page = Page::where('slug', 'rules')->firstOrFail();

        $this->actingAs($admin)->put('/admin/pages/'.$page->id, [
            'title' => 'House rules',
            'section' => 'help',
            'position' => 5,
            'in_help_index' => 1,
            'body' => "[h]One rule[/h]\nBe kind to each other.",
        ])->assertRedirect('/admin/pages');

        $this->get('/help/rules')->assertOk()->assertSee('Be kind to each other.');
        $this->assertSame($admin->id, $page->fresh()->updated_by);
    }

    public function test_a_member_cannot_open_the_page_editor(): void
    {
        $member = $this->makeUser();
        $page = Page::where('slug', 'rules')->firstOrFail();

        $this->actingAs($member)->get('/admin/pages')->assertForbidden();
        $this->actingAs($member)->put('/admin/pages/'.$page->id, [])->assertForbidden();
    }

    public function test_an_admin_reads_contact_messages_and_marks_them_handled(): void
    {
        $admin = $this->makeAdmin();
        $message = ContactMessage::create([
            'name' => 'Nadia',
            'email' => 'nadia@example.com',
            'subject' => 'Technical problem',
            'message' => 'The search page returns an error for me.',
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($admin)->get('/admin/contact-messages')
            ->assertOk()
            ->assertSee('The search page returns an error for me.');

        $this->actingAs($admin)->post('/admin/contact-messages/'.$message->id.'/handled')->assertRedirect();

        $message->refresh();
        $this->assertTrue($message->handled);
        $this->assertNotNull($message->handled_at);

        $this->actingAs($admin)->get('/admin/contact-messages?filter=handled')->assertOk()->assertSee('nadia@example.com');
    }
}
