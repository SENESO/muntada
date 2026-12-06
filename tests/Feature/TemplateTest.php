<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Services\TemplateRepository;
use Illuminate\Support\Facades\File;

class TemplateTest extends ForumTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Edited copies live on disk, outside the test transaction.
        File::deleteDirectory(storage_path(TemplateRepository::DIR));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path(TemplateRepository::DIR));

        parent::tearDown();
    }

    public function test_the_admin_template_list_shows_every_template(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/admin/templates')
            ->assertOk()
            ->assertSee('partials.thread-row')
            ->assertSee('threads.show')
            ->assertSee('layouts.app');
    }

    public function test_the_list_can_be_filtered_by_name(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/admin/templates?q=thread')
            ->assertOk()
            ->assertSee('threads.show')
            ->assertDontSee('layouts.app');
    }

    public function test_the_editor_opens_with_the_shipped_template(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/admin/templates/partials.breadcrumbs/edit')
            ->assertOk()
            ->assertSee('breadcrumbs')
            ->assertSee('Forums');
    }

    public function test_an_edited_template_is_used_instead_of_the_shipped_one(): void
    {
        $this->actingAs($this->makeAdmin())
            ->put('/admin/templates/partials.breadcrumbs', [
                'content' => '<nav class="breadcrumbs">EDITED BREADCRUMBS</nav>',
            ])
            ->assertRedirect('/admin/templates/partials.breadcrumbs/edit');

        $this->assertSame(
            '<nav class="breadcrumbs">EDITED BREADCRUMBS</nav>',
            trim(view('partials.breadcrumbs', ['crumbs' => []])->render()),
        );

        $this->assertDatabaseHas('templates', ['key' => 'partials.breadcrumbs']);
    }

    public function test_an_edit_reaches_the_page_that_uses_the_template(): void
    {
        $this->actingAs($this->makeAdmin())
            ->put('/admin/templates/partials.breadcrumbs', [
                'content' => '<nav class="breadcrumbs">EDITED BREADCRUMBS</nav>',
            ]);

        $node = \App\Models\Node::query()->where('node_type', 'forum')->orderBy('id')->first();

        $this->followingRedirects()
            ->get('/forums/'.$node->id)
            ->assertOk()
            ->assertSee('EDITED BREADCRUMBS');
    }

    public function test_a_template_that_does_not_compile_is_rejected(): void
    {
        $this->actingAs($this->makeAdmin())
            ->from('/admin/templates/partials.breadcrumbs/edit')
            ->put('/admin/templates/partials.breadcrumbs', [
                'content' => '<nav><?php echo ; ?></nav>',
            ])
            ->assertSessionHasErrors('content');

        $this->assertDatabaseCount('templates', 0);
        $this->assertFalse(File::exists(storage_path(TemplateRepository::DIR.'/partials/breadcrumbs.blade.php')));
    }

    public function test_reverting_puts_the_shipped_template_back(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->put('/admin/templates/partials.breadcrumbs', [
            'content' => '<nav class="breadcrumbs">EDITED BREADCRUMBS</nav>',
        ]);

        $this->actingAs($admin)
            ->post('/admin/templates/partials.breadcrumbs/revert')
            ->assertRedirect('/admin/templates/partials.breadcrumbs/edit');

        $this->assertDatabaseCount('templates', 0);
        $this->assertStringContainsString(
            'Forums',
            view('partials.breadcrumbs', ['crumbs' => []])->render(),
        );
    }

    public function test_an_edit_is_written_back_to_disk_when_storage_is_wiped(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->put('/admin/templates/partials.breadcrumbs', [
            'content' => '<nav class="breadcrumbs">EDITED BREADCRUMBS</nav>',
        ]);

        File::deleteDirectory(storage_path(TemplateRepository::DIR));

        $this->actingAs($admin)->get('/admin/templates')->assertOk();

        $this->assertStringContainsString(
            'EDITED BREADCRUMBS',
            view('partials.breadcrumbs', ['crumbs' => []])->render(),
        );
    }

    public function test_an_unknown_template_cannot_be_edited(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/admin/templates/../.env/edit')
            ->assertNotFound();

        $this->actingAs($this->makeAdmin())
            ->put('/admin/templates/nope.missing', ['content' => 'x'])
            ->assertNotFound();
    }

    public function test_a_member_cannot_open_the_template_editor(): void
    {
        $this->actingAs($this->makeUser())
            ->get('/admin/templates')
            ->assertForbidden();
    }
}
