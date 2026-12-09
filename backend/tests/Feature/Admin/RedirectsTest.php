<?php

namespace Tests\Feature\Admin;

use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

class RedirectsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function redirect(array $attributes = []): Redirect
    {
        return Redirect::create($attributes + ['from_path' => '/old-page', 'to_url' => '/new-page', 'status_code' => 301]);
    }

    private function form(array $override = []): array
    {
        return $override + ['from_path' => '/old-thing', 'to_url' => '/projects', 'status_code' => '301', 'is_active' => '1'];
    }

    public function test_content_editors_can_open_the_list_and_the_sales_team_cannot(): void
    {
        $this->signInAs('Content Editor');
        $this->get('/admin/redirects')->assertOk()->assertSee('New redirect');

        $this->signInAs('Sales Agent');
        $this->get('/admin/redirects')->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/redirects', $this->form())->assertForbidden();
    }

    public function test_the_list_shows_the_rules_newest_change_first_and_can_be_searched(): void
    {
        $this->signInAs('Admin');
        $this->redirect(['from_path' => '/a', 'to_url' => '/older', 'note' => 'a note'])->forceFill(['updated_at' => now()->subDay()])->saveQuietly();
        $this->redirect(['from_path' => '/b', 'to_url' => 'https://example.com/newer', 'status_code' => 302]);

        $this->get('/admin/redirects')->assertOk()
            ->assertSeeInOrder(['/b', 'https://example.com/newer', '302', '/a', '/older', '301'])
            ->assertSee('Old address')->assertSee('New address')->assertSee('Active');
        $this->get('/admin/redirects?search=older')->assertSee('/a')->assertDontSee('example.com');
        $this->get('/admin/redirects?search=%2Fb')->assertSee('example.com')->assertDontSee('/older');
        $this->get('/admin/redirects?sort=from_path&dir=asc')->assertSeeInOrder(['/a', '/b']);
    }

    public function test_the_new_form_has_the_texts_and_the_defaults(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin/redirects/create')->assertOk()
            ->assertSee('Path on this site that visitors and Google still use, for example /projects/old-name.')
            ->assertSee('A path on this site (/projects/new-name) or a full link (https://...).')
            ->assertSee('placeholder="/old-page"', false)->assertSee('placeholder="/projects/new-name"', false)
            ->assertSee('301 Permanent (recommended)')->assertSee('302 Temporary')
            ->assertSee('<option value="301" selected>', false);
    }

    public function test_the_old_address_is_tidied_when_saved(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/redirects', $this->form(['from_path' => '/old-thing/']))->assertRedirect('/admin/redirects');
        $this->post('/admin/redirects', $this->form(['from_path' => '/Some/Path/?a=1', 'to_url' => 'https://example.com/x']))->assertRedirect('/admin/redirects');

        $this->assertDatabaseHas('redirects', ['from_path' => '/old-thing', 'to_url' => '/projects', 'status_code' => 301, 'is_active' => true]);
        $this->assertDatabaseHas('redirects', ['from_path' => '/Some/Path', 'to_url' => 'https://example.com/x']);
        $this->get('/admin/redirects')->assertSee('Redirect created.');
    }

    public function test_bad_input_is_refused(): void
    {
        $this->signInAs('Admin');

        $this->from('/admin/redirects/create')->post('/admin/redirects', $this->form(['from_path' => 'old-thing']))
            ->assertRedirect('/admin/redirects/create')->assertSessionHasErrors(['from_path' => 'Start with a slash, for example /old-page.']);
        $this->post('/admin/redirects', $this->form(['to_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors(['to_url' => 'Use a path that starts with / or a full https:// link.']);
        $this->post('/admin/redirects', $this->form(['to_url' => 'ftp://x.test/a']))->assertSessionHasErrors(['to_url']);
        $this->post('/admin/redirects', $this->form(['to_url' => 'projects']))->assertSessionHasErrors(['to_url']);
        $this->post('/admin/redirects', $this->form(['status_code' => '307']))->assertSessionHasErrors(['status_code']);
        $this->post('/admin/redirects', $this->form(['status_code' => '']))->assertSessionHasErrors(['status_code']);
        $this->post('/admin/redirects', ['from_path' => '', 'to_url' => '', 'status_code' => '301'])->assertSessionHasErrors(['from_path', 'to_url']);
        $this->post('/admin/redirects', $this->form(['from_path' => '/'.str_repeat('a', 255)]))->assertSessionHasErrors(['from_path']);
        $this->post('/admin/redirects', $this->form(['to_url' => '/'.str_repeat('a', 500)]))->assertSessionHasErrors(['to_url']);
        $this->post('/admin/redirects', $this->form(['note' => str_repeat('n', 256)]))->assertSessionHasErrors(['note']);
        $this->assertSame(0, Redirect::count());
    }

    public function test_both_status_codes_and_an_https_target_are_accepted(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/redirects', $this->form(['from_path' => '/a', 'status_code' => '302', 'to_url' => 'HTTPS://example.com/d', 'note' => 'Campaign']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('redirects', ['from_path' => '/a', 'status_code' => 302, 'note' => 'Campaign']);
    }

    public function test_an_old_address_can_only_be_used_once_even_when_typed_with_a_trailing_slash(): void
    {
        $this->signInAs('Admin');
        $this->redirect(['from_path' => '/old-page']);

        $this->from('/admin/redirects/create')->post('/admin/redirects', $this->form(['from_path' => '/old-page']))
            ->assertSessionHasErrors(['from_path' => 'The old address has already been taken.']);
        $this->post('/admin/redirects', $this->form(['from_path' => '/old-page/']))->assertSessionHasErrors(['from_path']);   // same address, no database error
        $this->post('/admin/redirects', $this->form(['from_path' => '/old-page/?x=1']))->assertSessionHasErrors(['from_path']);
        $this->assertSame(1, Redirect::count());
    }

    public function test_a_redirect_can_keep_its_own_address_when_edited(): void
    {
        $this->signInAs('Admin');
        $r = $this->redirect();
        $other = $this->redirect(['from_path' => '/other']);

        $this->put("/admin/redirects/{$r->id}", $this->form(['from_path' => '/old-page/', 'to_url' => '/changed', 'status_code' => '302']))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/redirects');
        $this->put("/admin/redirects/{$r->id}", $this->form(['from_path' => '/other']))->assertSessionHasErrors(['from_path']);

        $r->refresh();
        $this->assertSame('/old-page', $r->from_path);
        $this->assertSame('/changed', $r->to_url);
        $this->assertSame(302, $r->status_code);
        $this->assertSame('/other', $other->fresh()->from_path);
        $this->get('/admin/redirects')->assertSee('Redirect saved.');
    }

    public function test_the_edit_page_is_filled_with_the_saved_values(): void
    {
        $this->signInAs('Admin');
        $r = $this->redirect(['from_path' => '/old-page', 'to_url' => 'https://example.com/x', 'status_code' => 302, 'note' => 'Hello', 'is_active' => false]);

        $html = $this->get("/admin/redirects/{$r->id}/edit")->assertOk()
            ->assertSee('value="/old-page"', false)->assertSee('value="https://example.com/x"', false)->assertSee('value="Hello"', false)
            ->assertSee('<option value="302" selected>', false)
            ->getContent();
        $this->assertMatchesRegularExpression('#name="is_active" value="1"\s*>#', $html);       // the switch is off: no "checked"
    }

    public function test_the_website_gets_active_redirects_and_sees_changes_at_once(): void
    {
        $this->signInAs('Admin');
        $this->getJson('/api/v1/redirects')->assertExactJson([]);   // fills the cache

        $this->post('/admin/redirects', $this->form(['from_path' => '/a', 'to_url' => '/b']))->assertRedirect('/admin/redirects');
        $this->post('/admin/redirects', $this->form(['from_path' => '/off', 'to_url' => '/z', 'is_active' => '0']))->assertRedirect('/admin/redirects');

        $this->assertSame([['from' => '/a', 'to' => '/b', 'status' => 301]], $this->getJson('/api/v1/redirects')->json());

        $r = Redirect::firstWhere('from_path', '/off');
        $this->postJson("/admin/redirects/{$r->id}/toggle", ['field' => 'is_active', 'value' => 1])->assertOk();
        $this->assertCount(2, $this->getJson('/api/v1/redirects')->json());

        $this->delete("/admin/redirects/{$r->id}")->assertRedirect('/admin/redirects');
        $this->assertCount(1, $this->getJson('/api/v1/redirects')->json());
        $this->get('/admin/redirects')->assertSee('Redirect deleted.');
    }

    public function test_bulk_delete_clears_the_cache_too(): void
    {
        $this->signInAs('Admin');
        $a = $this->redirect(['from_path' => '/a']);
        $b = $this->redirect(['from_path' => '/b']);
        $c = $this->redirect(['from_path' => '/c']);
        $this->getJson('/api/v1/redirects')->assertJsonCount(3);

        $this->post('/admin/redirects/bulk-delete', ['ids' => [$a->id, $b->id]])->assertRedirect('/admin/redirects');

        $this->assertSame([$c->id], Redirect::pluck('id')->all());
        $this->getJson('/api/v1/redirects')->assertJsonCount(1);
        $this->get('/admin/redirects')->assertSee('2 redirects deleted.');
    }

    public function test_there_is_no_delete_button_on_the_rows(): void
    {
        $this->signInAs('Admin');
        $this->redirect();

        $html = $this->get('/admin/redirects')->getContent();
        $this->assertStringNotContainsString('title="Delete"', $html);
        $this->assertStringContainsString('Delete selected', $html);   // bulk delete is there
    }
}
