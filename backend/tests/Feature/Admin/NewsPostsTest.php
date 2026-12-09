<?php

namespace Tests\Feature\Admin;

use App\Models\NewsPost;
use App\Models\Redirect;
use App\Support\Html;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\AdminTesting;
use Tests\Concerns\SubmitsRenderedForms;
use Tests\Concerns\WatchesRevalidation;
use Tests\TestCase;

/** The news resource: news, events and blog posts with a cover, a rich text, a gallery in `extras` and the 301 on a new slug. */
class NewsPostsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;
    use SubmitsRenderedForms;
    use WatchesRevalidation;

    private function aPost(array $attributes = []): NewsPost
    {
        static $n = 0;
        $n++;

        return NewsPost::create($attributes + [
            'slug' => "post-{$n}", 'title' => "Post {$n}", 'kind' => 'news', 'is_published' => true, 'published_at' => '2024-01-02 21:42:09',
        ]);
    }

    // ---- list --------------------------------------------------------------------------------------------------------

    public function test_the_list_shows_the_newest_post_first_with_cover_type_and_date(): void
    {
        $this->signInAs('Content Editor');
        $this->aPost(['title' => 'Old news', 'published_at' => '2023-05-01 10:00:00']);
        $this->aPost(['title' => 'Fresh event', 'kind' => 'event', 'published_at' => '2024-06-15 09:30:00', 'header_image' => ['path' => 'news/cover.jpg']]);
        $this->aPost(['title' => 'A blog', 'kind' => 'blog', 'published_at' => '2024-01-02 21:42:09', 'is_published' => false]);

        $this->get('/admin/news-posts')->assertOk()
            ->assertSeeInOrder(['Fresh event', 'A blog', 'Old news'])
            ->assertSee('15 Jun 2024')->assertSee('02 Jan 2024')->assertSee('01 May 2023')
            ->assertSee('news/cover.jpg')
            ->assertSee('New news post')->assertSee('data-select-all', false)
            ->assertSee('News &amp; Events', false);
    }

    public function test_the_list_can_be_searched_filtered_and_sorted(): void
    {
        $this->signInAs('Admin');
        $this->aPost(['title' => 'Old news', 'kind' => 'news', 'published_at' => '2023-05-01 10:00:00']);
        $this->aPost(['title' => 'Fresh event', 'kind' => 'event', 'published_at' => '2024-06-15 09:30:00']);
        $this->aPost(['title' => 'A blog', 'kind' => 'blog', 'published_at' => '2024-01-02 21:42:09']);

        $this->get('/admin/news-posts?search=fresh')->assertSee('Fresh event')->assertDontSee('Old news')->assertDontSee('A blog');
        $this->get('/admin/news-posts?filters[kind]=blog')->assertSee('A blog')->assertDontSee('Fresh event')->assertDontSee('Old news');
        $this->get('/admin/news-posts?filters[kind]=news')->assertSee('Old news')->assertDontSee('A blog');
        $this->get('/admin/news-posts?sort=kind&dir=asc')->assertSeeInOrder(['A blog', 'Fresh event', 'Old news']);
        $this->get('/admin/news-posts?sort=published_at&dir=asc')->assertSeeInOrder(['Old news', 'A blog', 'Fresh event']);
        $this->get('/admin/news-posts')->assertSee('<option value="event"', false)->assertSee('<option value="blog"', false);
    }

    public function test_a_long_title_is_cut_in_the_list(): void
    {
        $this->signInAs('Admin');
        $this->aPost(['title' => str_repeat('Long ', 30).'END']);

        $this->get('/admin/news-posts')->assertOk()->assertDontSee('END')->assertSee('Long Long');
    }

    public function test_the_published_switch_in_the_list_saves_and_tells_the_website(): void
    {
        $this->signInAs('Content Editor');
        $post = $this->aPost();
        $this->frontendListens();

        $this->postJson("/admin/news-posts/{$post->id}/toggle", ['field' => 'is_published', 'value' => 0])->assertOk();
        $this->assertFalse($post->fresh()->is_published);
        $this->assertSiteTold('news');

        $this->postJson("/admin/news-posts/{$post->id}/toggle", ['field' => 'kind', 'value' => 1])->assertForbidden(); // not a switch of the list
        $this->assertSame('news', $post->fresh()->kind);
    }

    // ---- access ------------------------------------------------------------------------------------------------------

    public function test_only_the_content_team_may_open_news(): void
    {
        $post = $this->aPost();
        foreach (['Super Admin', 'Admin', 'Content Editor'] as $role) {
            $this->signInAs($role);
            $this->get('/admin/news-posts')->assertOk();
            $this->get('/admin/news-posts/create')->assertOk();
            $this->get("/admin/news-posts/{$post->id}/edit")->assertOk();
        }

        foreach (['Sales Manager', 'Sales Agent'] as $role) {
            $this->signInAs($role);
            $this->get('/admin/news-posts')->assertRedirect(route('admin.dashboard'));
            $this->get('/admin/news-posts/create')->assertRedirect(route('admin.dashboard'));
            $this->get("/admin/news-posts/{$post->id}/edit")->assertRedirect(route('admin.dashboard'));
            $this->post('/admin/news-posts', ['title' => 'X'])->assertForbidden();
            $this->put("/admin/news-posts/{$post->id}", ['title' => 'X'])->assertForbidden();
            $this->delete("/admin/news-posts/{$post->id}")->assertForbidden();
            $this->postJson("/admin/news-posts/{$post->id}/toggle", ['field' => 'is_published', 'value' => 0])->assertForbidden();
        }
        $this->assertSame(1, NewsPost::count());
        $this->assertTrue($post->fresh()->is_published);
    }

    // ---- the form ----------------------------------------------------------------------------------------------------

    public function test_the_form_has_the_old_sections_fields_and_help_texts(): void
    {
        $this->signInAs('Admin');
        $post = $this->aPost();

        $html = $this->get("/admin/news-posts/{$post->id}/edit")->assertOk()
            ->assertSeeInOrder(['Post', 'Cover image and text', 'Search engines and sharing'])
            ->assertSee('Web address: /news-events/your-slug. If you change it later the old address is redirected automatically.')
            ->assertSee('Blog (not in the News & Events list)')
            ->assertSee('Date shown on the post')->assertSee('Newest first in the list. A future date hides the post until then.')
            ->assertSee('Published')
            ->assertSee('Cover image (landscape works best)')->assertSee('Text')
            ->assertSee('More photos (shown as a slider under the text)')
            ->assertSee('Page title')->assertSee('Empty = the post title.')
            ->assertSee('Meta description')->assertSee('Empty = the first part of the text.')
            ->assertSee('Social share image')
            ->assertSee('Delete news post?')
            ->getContent();

        // the three pictures (cover, photos, share image) go to the news folder
        preg_match_all('/data-directory="([^"]*)"/', $html, $directories);
        $this->assertSame(['news', 'news', 'news'], $directories[1]);
        // the search engine part starts folded
        $this->assertMatchesRegularExpression('/Search engines and sharing/', $html);
    }

    public function test_the_new_post_form_starts_as_a_published_news_post_dated_now(): void
    {
        $this->signInAs('Content Editor');
        $this->travelTo(Carbon::create(2030, 5, 6, 7, 8, 9));

        $html = $this->get('/admin/news-posts/create')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="news"\s+selected/', $html);
        $this->assertStringContainsString('value="2030-05-06T07:08"', $html);
        $this->assertMatchesRegularExpression('/name="is_published"[^>]*checked|checked[^>]*name="is_published"/s', $html);
    }

    public function test_a_post_is_created_from_its_form_with_the_defaults(): void
    {
        $this->signInAs('Content Editor');
        $this->travelTo(Carbon::create(2030, 5, 6, 7, 8, 9));
        $this->frontendListens();

        $this->submitCreateForm('news-posts', fn (array $input) => ['title' => 'Eid Greetings', 'slug' => 'eid-greetings'] + $input)
            ->assertRedirect('/admin/news-posts')->assertSessionHasNoErrors();

        $post = NewsPost::firstWhere('slug', 'eid-greetings');
        $this->assertSame('Eid Greetings', $post->title);
        $this->assertSame('news', $post->kind);
        $this->assertTrue($post->is_published);
        $this->assertSame('2030-05-06 07:08:00', $post->published_at->format('Y-m-d H:i:s'));
        $this->assertNull($post->header_image);
        $this->assertSiteTold('news');
        $this->get('/admin/news-posts')->assertSee('News post created.');
    }

    public function test_a_post_is_created_with_every_field(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/news-posts', [
            'title' => 'Handover ceremony', 'slug' => 'handover-ceremony', 'kind' => 'event', 'published_at' => '2029-12-01T10:30', 'is_published' => '0',
            'header_image' => 'news/cover.jpg',
            'body' => '<p onclick="x()">Hello <b style="color:red">world</b></p><script>alert(1)</script><h2>Title</h2>',
            'extras' => ['gallery' => ['news/a.jpg', 'news/b.jpg']],
            'seo_title' => 'Handover', 'seo_description' => 'About the handover', 'og_image' => 'news/share.jpg',
        ])->assertRedirect('/admin/news-posts')->assertSessionHasNoErrors();

        $post = NewsPost::firstWhere('slug', 'handover-ceremony');
        $this->assertSame('event', $post->kind);
        $this->assertFalse($post->is_published);
        $this->assertSame('2029-12-01 10:30:00', $post->published_at->format('Y-m-d H:i:s'));
        $this->assertSame(['path' => 'news/cover.jpg'], $post->header_image);
        $this->assertSame(['gallery' => [['path' => 'news/a.jpg'], ['path' => 'news/b.jpg']]], $post->extras);
        $this->assertSame(['path' => 'news/share.jpg'], $post->og_image);
        $this->assertSame('Handover', $post->seo_title);
        $this->assertSame('About the handover', $post->seo_description);
        $this->assertSame(Html::clean('<p onclick="x()">Hello <b style="color:red">world</b></p><script>alert(1)</script><h2>Title</h2>'), $post->body);
        $this->assertStringNotContainsString('onclick', $post->body);
        $this->assertStringNotContainsString('<script', $post->body);
        $this->assertStringContainsString('<h2>Title</h2>', $post->body);
    }

    public function test_saving_an_untouched_post_changes_nothing_that_matters(): void
    {
        $this->signInAs('Content Editor');
        $post = $this->aPost([
            'kind' => 'blog', 'header_image' => ['path' => 'news/cover.jpg'], 'og_image' => ['path' => 'news/share.jpg'],
            'body' => '<p>Hello <strong>world</strong></p><h2>Heading</h2><ul><li>One</li></ul><blockquote>Quote</blockquote>',
            'extras' => ['gallery' => [['path' => 'news/a.jpg'], ['path' => 'news/b.jpg']], 'video' => 'https://youtu.be/x', 'legacy' => ['a' => 1]],
            'seo_title' => 'SEO title', 'seo_description' => 'SEO description',
        ]);
        $before = $post->fresh()->getAttributes();

        $this->submitEditForm('news-posts', $post->id)->assertRedirect('/admin/news-posts')->assertSessionHasNoErrors();

        $after = $post->fresh();
        foreach (['title', 'slug', 'kind', 'body', 'seo_title', 'seo_description', 'is_published', 'header_image', 'og_image', 'extras'] as $column) {
            $this->assertEquals($before[$column], $after->getAttributes()[$column], "{$column} changed");
        }
        $this->assertSame($before['published_at'], $after->getAttributes()['published_at'], 'the seconds of the date stay');
    }

    public function test_an_imported_post_is_tidied_once_and_then_stays_the_same(): void
    {
        $this->signInAs('Content Editor');
        $imported = '<p class="x" data-block-key="ab12c">Hello <b style="color:red">world</b></p><div data-block-key="zz">Loose text</div><p><br></p>';
        $post = $this->aPost(['body' => $imported, 'extras' => null, 'header_image' => ['path' => 'news/cover.jpg', 'alt' => 'Old', 'width' => 800]]);

        $this->submitEditForm('news-posts', $post->id)->assertRedirect('/admin/news-posts')->assertSessionHasNoErrors();

        $saved = $post->fresh();
        $this->assertSame(Html::clean($imported), $saved->body);
        $this->assertStringNotContainsString('data-block-key', $saved->body);
        $this->assertSame(['path' => 'news/cover.jpg'], $saved->header_image);

        $body = $saved->body;
        $this->submitEditForm('news-posts', $post->id)->assertRedirect('/admin/news-posts');
        $this->assertSame($body, $post->fresh()->body);
    }

    public function test_a_post_without_text_pictures_or_extras_can_be_saved(): void
    {
        $this->signInAs('Content Editor');
        $post = $this->aPost(['body' => null, 'extras' => null, 'header_image' => null, 'published_at' => null]);

        $this->submitEditForm('news-posts', $post->id)->assertRedirect('/admin/news-posts')->assertSessionHasNoErrors();

        $this->assertNull($post->fresh()->header_image);
        $this->assertNull($post->fresh()->published_at);
    }

    public function test_the_gallery_is_edited_without_touching_the_other_extras(): void
    {
        $this->signInAs('Content Editor');
        $post = $this->aPost(['extras' => ['gallery' => [['path' => 'news/a.jpg'], ['path' => 'news/b.jpg'], ['path' => 'news/c.jpg']], 'video' => 'https://youtu.be/x']]);

        $this->submitEditForm('news-posts', $post->id, function (array $input) {
            $input['extras']['gallery'] = ['news/c.jpg', 'news/a.jpg', 'news/d.jpg']; // b goes, d is new, c moves up

            return $input;
        })->assertRedirect('/admin/news-posts')->assertSessionHasNoErrors();

        $this->assertSame([['path' => 'news/c.jpg'], ['path' => 'news/a.jpg'], ['path' => 'news/d.jpg']], $post->fresh()->extras['gallery']);
        $this->assertSame('https://youtu.be/x', $post->fresh()->extras['video']);

        $this->submitEditForm('news-posts', $post->id, function (array $input) {
            $input['extras']['gallery'] = [];

            return $input;
        })->assertRedirect('/admin/news-posts');

        $this->assertEmpty($post->fresh()->extras['gallery'] ?? []);
        $this->assertSame('https://youtu.be/x', $post->fresh()->extras['video']);
    }

    public function test_editing_changes_only_what_was_edited(): void
    {
        $this->signInAs('Content Editor');
        $post = $this->aPost(['body' => '<p>Keep me</p>', 'header_image' => ['path' => 'news/cover.jpg'], 'seo_title' => 'Keep SEO']);

        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['title' => 'A better title', 'kind' => 'event', 'is_published' => '0'] + $input)
            ->assertRedirect('/admin/news-posts');

        $post->refresh();
        $this->assertSame('A better title', $post->title);
        $this->assertSame('event', $post->kind);
        $this->assertFalse($post->is_published);
        $this->assertSame('<p>Keep me</p>', $post->body);
        $this->assertSame(['path' => 'news/cover.jpg'], $post->header_image);
        $this->assertSame('Keep SEO', $post->seo_title);
        $this->assertSame('2024-01-02 21:42:09', $post->published_at->format('Y-m-d H:i:s'));
        $this->get('/admin/news-posts')->assertSee('News post saved.');
    }

    public function test_the_date_changes_when_it_is_edited_and_can_be_cleared(): void
    {
        $this->signInAs('Admin');
        $post = $this->aPost();

        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['published_at' => '2025-03-04T05:06'] + $input)->assertRedirect('/admin/news-posts');
        $this->assertSame('2025-03-04 05:06:00', $post->fresh()->published_at->format('Y-m-d H:i:s'));

        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['published_at' => ''] + $input)->assertRedirect('/admin/news-posts');
        $this->assertNull($post->fresh()->published_at);
    }

    public function test_a_new_slug_leaves_a_301_from_the_old_address(): void
    {
        $this->signInAs('Admin');
        $post = $this->aPost(['slug' => 'eid-greetings']);

        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['slug' => 'eid-ul-fitr-greetings'] + $input)->assertRedirect('/admin/news-posts');
        $this->assertDatabaseHas('redirects', ['from_path' => '/news-events/eid-greetings', 'to_url' => '/news-events/eid-ul-fitr-greetings', 'status_code' => 301]);

        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['title' => 'Renamed'] + $input)->assertRedirect('/admin/news-posts');
        $this->assertSame(1, Redirect::count()); // editing other fields adds none
    }

    // ---- validation --------------------------------------------------------------------------------------------------

    public function test_the_fields_are_checked(): void
    {
        $this->signInAs('Admin');
        $other = $this->aPost(['slug' => 'taken']);
        $post = $this->aPost();

        $this->submitEditForm('news-posts', $post->id, fn (array $input) => [
            'title' => '', 'slug' => '', 'kind' => 'story', 'published_at' => 'someday',
            'seo_title' => str_repeat('t', 161), 'seo_description' => str_repeat('d', 301),
            'header_image' => '../x.jpg', 'og_image' => '/etc/passwd',
            'extras' => ['gallery' => ['../y.jpg']],
        ] + $input)->assertSessionHasErrors(['title', 'slug', 'kind', 'published_at', 'seo_title', 'seo_description', 'header_image', 'og_image', 'extras.gallery.0']);

        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['title' => str_repeat('n', 501)] + $input)->assertSessionHasErrors('title');
        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['title' => str_repeat('n', 500)] + $input)->assertSessionHasNoErrors();
        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['slug' => 'Not A Slug!'] + $input)->assertSessionHasErrors('slug');
        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['slug' => str_repeat('s', 191)] + $input)->assertSessionHasErrors('slug');
        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['slug' => 'taken'] + $input)->assertSessionHasErrors('slug');
        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['slug' => $post->slug, 'seo_title' => str_repeat('t', 160), 'seo_description' => str_repeat('d', 300)] + $input)->assertSessionHasNoErrors(); // the edges are fine
        $this->assertSame('taken', $other->fresh()->slug);
    }

    public function test_creating_needs_a_title_a_slug_and_a_type(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/news-posts', [])->assertSessionHasErrors(['title', 'slug', 'kind']);
        $this->assertSame(0, NewsPost::count());
    }

    public function test_a_slug_used_by_another_post_is_refused_even_for_another_type(): void
    {
        $this->signInAs('Admin');
        $news = $this->aPost(['slug' => 'annual-report', 'kind' => 'news']);
        // older imported data can hold the same slug twice (the database allows it)
        $blog = $this->aPost(['slug' => 'annual-report', 'kind' => 'blog']);

        $this->post('/admin/news-posts', ['title' => 'New', 'slug' => 'annual-report', 'kind' => 'event'])->assertSessionHasErrors('slug');
        $this->assertSame(2, NewsPost::count());

        $this->submitEditForm('news-posts', $blog->id)->assertSessionHasErrors('slug');                              // as before: the rule is "unique among the others"
        $this->submitEditForm('news-posts', $news->id, fn (array $input) => ['slug' => 'annual-report-2024'] + $input)->assertSessionHasNoErrors(); // renaming one frees it
    }

    public function test_a_failed_save_shows_the_typed_values_and_the_notice_again(): void
    {
        $this->signInAs('Admin');
        $post = $this->aPost();

        $this->submitEditForm('news-posts', $post->id, fn (array $input) => ['title' => '', 'seo_title' => 'Typed but not saved'] + $input)->assertSessionHasErrors('title');

        $this->get("/admin/news-posts/{$post->id}/edit")->assertOk()
            ->assertSee('Please fix the highlighted fields.')->assertSee('The title field is required.')
            ->assertSee('Typed but not saved');
        $this->assertNotSame('Typed but not saved', $post->fresh()->seo_title);
    }

    // ---- delete ------------------------------------------------------------------------------------------------------

    public function test_a_post_is_deleted_from_its_edit_page_and_the_website_is_told(): void
    {
        $this->signInAs('Content Editor');
        $post = $this->aPost();
        $this->frontendListens();

        $this->get("/admin/news-posts/{$post->id}/edit")->assertSee('Delete news post?')->assertSee('This cannot be undone.');
        $this->delete("/admin/news-posts/{$post->id}")->assertRedirect('/admin/news-posts');

        $this->assertNull(NewsPost::find($post->id));
        $this->assertSiteTold('news');
        $this->get('/admin/news-posts')->assertSee('News post deleted.');
    }

    public function test_several_posts_are_deleted_at_once(): void
    {
        $this->signInAs('Admin');
        $a = $this->aPost();
        $b = $this->aPost();
        $c = $this->aPost();

        $this->get('/admin/news-posts')->assertSee('Delete the selected news posts?');
        $this->post('/admin/news-posts/bulk-delete', ['ids' => [$a->id, $b->id]])->assertRedirect('/admin/news-posts');

        $this->assertSame([$c->id], NewsPost::pluck('id')->all());
        $this->get('/admin/news-posts')->assertSee('2 news posts deleted.');
    }

    public function test_saving_a_post_tells_the_website(): void
    {
        $this->signInAs('Admin');
        $post = $this->aPost();
        $this->frontendListens();

        $this->submitEditForm('news-posts', $post->id)->assertRedirect('/admin/news-posts');

        $this->assertSiteTold('news');
    }
}
