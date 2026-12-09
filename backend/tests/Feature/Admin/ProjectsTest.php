<?php

namespace Tests\Feature\Admin;

use App\Models\Icon;
use App\Models\Location;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Redirect;
use App\Support\ProjectSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\Concerns\SubmitsRenderedForms;
use Tests\Concerns\WatchesRevalidation;
use Tests\TestCase;

/** The projects resource: list, filters, drag order, the tabbed form with its sections builder, delete, the 301 on a new slug. */
class ProjectsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;
    use SubmitsRenderedForms;
    use WatchesRevalidation;

    protected function setUp(): void
    {
        parent::setUp();
        Icon::create(['key' => 'custom-gym', 'label' => 'Gym', 'svg' => '<svg></svg>']);
        Icon::create(['key' => 'custom-pool', 'label' => 'Pool', 'svg' => '<svg></svg>']);
    }

    private function aStatus(string $name = 'Ongoing'): ProjectStatus
    {
        return ProjectStatus::firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name, 'sort_order' => 1]);
    }

    private function aLocation(string $name = 'Gulshan'): Location
    {
        return Location::firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name, 'sort_order' => 1]);
    }

    private function aProject(array $attributes = []): Project
    {
        static $n = 0;
        $n++;

        return Project::create($attributes + [
            'slug' => "project-{$n}", 'name' => "Project {$n}", 'layout' => 'platinum', 'project_type' => 'residential',
            'status_id' => $this->aStatus()->id, 'location_id' => $this->aLocation()->id, 'is_published' => true,
        ]);
    }

    /** One section of every type, in the shape the form saves. */
    private function sections(): array
    {
        return [
            ['id' => 's-banner', 'type' => 'banner', 'data' => ['title' => 'Helix', 'subtitle' => 'AN ODE', 'brief' => 'Brief', 'image' => ['path' => 'projects/hero.jpg'], 'small_image' => ['path' => 'projects/small.jpg'], 'small_image_text' => 'Small', 'floating_image' => ['path' => 'projects/float.jpg'], 'floating_image_text' => 'Floating']],
            ['id' => 's-overview', 'type' => 'overview', 'data' => ['title' => 'At A Glance', 'text' => 'Text', 'image' => ['path' => 'projects/o.jpg'], 'stats' => [['title' => 'Floors', 'subtitle' => '12'], ['title' => 'Parking', 'subtitle' => '72']], 'facts' => [['title' => 'Land Area', 'subtitle' => '26 Kathas']]]],
            ['id' => 's-text', 'type' => 'text_block', 'data' => ['text' => 'Big text']],
            ['id' => 's-amen', 'type' => 'amenities', 'data' => ['title' => 'Features & Amenities', 'subtitle' => 'Sub', 'image' => ['path' => 'projects/a.jpg'], 'slider' => [['path' => 'projects/s1.jpg'], ['path' => 'projects/s2.jpg']], 'items' => [['icon' => 'custom-gym', 'text' => 'Gym'], ['icon' => 'custom-pool', 'text' => 'Pool']]]],
            ['id' => 's-gallery', 'type' => 'gallery', 'data' => ['title' => 'Gallery', 'images' => [['path' => 'projects/g1.jpg']]]],
            ['id' => 's-video', 'type' => 'video', 'data' => ['items' => [['url' => 'https://youtu.be/abc', 'thumbnail' => ['path' => 'projects/v.jpg']]], 'button_label' => 'Watch', 'button_url' => 'https://youtu.be/abc']],
            ['id' => 's-vr', 'type' => 'vr', 'data' => ['title' => 'VR', 'image' => ['path' => 'projects/vr.jpg'], 'button_label' => 'Open', 'button_url' => 'https://vr.test']],
            ['id' => 's-location', 'type' => 'location', 'data' => ['title' => 'Project Location', 'subtitle' => 'Gulshan', 'name' => 'Helix', 'image' => ['path' => 'projects/map.jpg'], 'button_label' => 'View on Map', 'button_url' => 'https://maps.test']],
            ['id' => 's-form', 'type' => 'contact_form', 'data' => ['title' => 'Interested?', 'subtitle' => 'Get In Touch']],
        ];
    }

    // ---- list --------------------------------------------------------------------------------------------------------

    public function test_the_list_shows_the_projects_with_their_status_and_location(): void
    {
        $this->signInAs('Content Editor');
        $this->aProject(['name' => 'Alpha Tower', 'slug' => 'alpha', 'sort_order' => 2, 'address' => 'Road 1, Gulshan', 'land_area' => '10 Kathas', 'number_of_stories' => 'G+12']);
        $this->aProject(['name' => 'Beta House', 'slug' => 'beta', 'sort_order' => 1, 'status_id' => $this->aStatus('Completed')->id, 'location_id' => $this->aLocation('Banani')->id, 'project_type' => 'commercial']);

        $this->get('/admin/projects')->assertOk()
            ->assertSeeInOrder(['Beta House', 'Alpha Tower'])              // lowest sort number first
            ->assertSee('Ongoing')->assertSee('Completed')->assertSee('Gulshan')->assertSee('Banani')
            ->assertSee('Road 1, Gulshan')->assertSee('10 Kathas')->assertSee('G+12')
            ->assertSee('New project')->assertSee('data-select-all', false)
            ->assertSee('Reorder');
    }

    public function test_the_list_can_be_searched_filtered_and_sorted(): void
    {
        $this->signInAs('Admin');
        $ongoing = $this->aStatus('Ongoing');
        $completed = $this->aStatus('Completed');
        $gulshan = $this->aLocation('Gulshan');
        $banani = $this->aLocation('Banani');
        $this->aProject(['name' => 'Alpha Tower', 'slug' => 'alpha', 'sort_order' => 1, 'status_id' => $ongoing->id, 'location_id' => $gulshan->id, 'address' => 'Lake Road']);
        $this->aProject(['name' => 'Beta House', 'slug' => 'beta', 'sort_order' => 2, 'status_id' => $completed->id, 'location_id' => $banani->id, 'project_type' => 'commercial']);
        $this->aProject(['name' => 'Gamma Court', 'slug' => 'gamma-court', 'sort_order' => 3, 'status_id' => $completed->id, 'location_id' => $gulshan->id]);

        $this->get('/admin/projects?search=beta')->assertSee('Beta House')->assertDontSee('Alpha Tower');
        $this->get('/admin/projects?search=Lake')->assertSee('Alpha Tower')->assertDontSee('Beta House');        // the address is searched too
        $this->get('/admin/projects?search=gamma-court')->assertSee('Gamma Court')->assertDontSee('Alpha Tower'); // and the slug
        $this->get('/admin/projects?filters[status]='.$completed->id)->assertSee('Beta House')->assertSee('Gamma Court')->assertDontSee('Alpha Tower');
        $this->get('/admin/projects?filters[location]='.$banani->id)->assertSee('Beta House')->assertDontSee('Gamma Court');
        $this->get('/admin/projects?filters[project_type]=commercial')->assertSee('Beta House')->assertDontSee('Alpha Tower');
        $this->get('/admin/projects?sort=name&dir=desc')->assertSeeInOrder(['Gamma Court', 'Beta House', 'Alpha Tower']);
        $this->get('/admin/projects?sort=status.name&dir=asc')->assertOk()->assertSeeInOrder(['Beta House', 'Gamma Court', 'Alpha Tower']); // Completed before Ongoing
        $this->get('/admin/projects?sort=location.name&dir=asc')->assertOk()->assertSeeInOrder(['Beta House', 'Alpha Tower']);          // Banani before Gulshan
    }

    public function test_the_filters_offer_every_status_and_location(): void
    {
        $this->signInAs('Admin');
        $this->aStatus('Ongoing');
        $this->aStatus('Upcoming');
        $this->aLocation('Banani');

        $this->get('/admin/projects')->assertOk()
            ->assertSee('<option value="'.$this->aStatus('Upcoming')->id.'"', false)
            ->assertSee('<option value="'.$this->aLocation('Banani')->id.'"', false)
            ->assertSee('Residential')->assertSee('Commercial');
    }

    public function test_the_rows_can_be_dragged_into_order(): void
    {
        $this->signInAs('Content Editor');
        $a = $this->aProject(['sort_order' => 1]);
        $b = $this->aProject(['sort_order' => 2]);
        $c = $this->aProject(['sort_order' => 3]);

        $this->get('/admin/projects?reorder=1')->assertOk()->assertSee('data-sortable-rows', false)->assertSee('Done reordering');

        $this->postJson('/admin/projects/reorder', ['order' => [$c->id, $a->id, $b->id]])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('toast.title', 'Order saved.');
        $this->assertSame([1, 2, 3], [$c->fresh()->sort_order, $a->fresh()->sort_order, $b->fresh()->sort_order]);

        $this->signInAs('Sales Agent');
        $this->postJson('/admin/projects/reorder', ['order' => [$a->id, $b->id, $c->id]])->assertForbidden();
        $this->assertSame(2, $a->fresh()->sort_order);
    }

    public function test_the_published_switch_in_the_list_saves_and_tells_the_website(): void
    {
        $this->signInAs('Content Editor');
        $p = $this->aProject();
        $this->frontendListens();

        $this->postJson("/admin/projects/{$p->id}/toggle", ['field' => 'is_published', 'value' => 0])->assertOk();
        $this->assertFalse($p->fresh()->is_published);
        $this->assertSiteTold('projects');

        $this->postJson("/admin/projects/{$p->id}/toggle", ['field' => 'sold_out', 'value' => 1])->assertForbidden(); // not a switch of the list
        $this->assertFalse($p->fresh()->sold_out);
    }

    // ---- access ----------------------------------------------------------------------------------------------------

    public function test_only_the_content_team_may_open_projects(): void
    {
        $p = $this->aProject();
        foreach (['Super Admin', 'Admin', 'Content Editor'] as $role) {
            $this->signInAs($role);
            $this->get('/admin/projects')->assertOk();
            $this->get('/admin/projects/create')->assertOk();
            $this->get("/admin/projects/{$p->id}/edit")->assertOk();
        }

        foreach (['Sales Manager', 'Sales Agent'] as $role) {
            $this->signInAs($role);
            $this->get('/admin/projects')->assertRedirect(route('admin.dashboard'));
            $this->get('/admin/projects/create')->assertRedirect(route('admin.dashboard'));
            $this->get("/admin/projects/{$p->id}/edit")->assertRedirect(route('admin.dashboard'));
            $this->post('/admin/projects', ['name' => 'X'])->assertForbidden();
            $this->put("/admin/projects/{$p->id}", ['name' => 'X'])->assertForbidden();
            $this->delete("/admin/projects/{$p->id}")->assertForbidden();
        }
        $this->assertNotNull(Project::find($p->id));
        $this->assertSame(1, Project::count());
    }

    public function test_the_menu_has_projects_and_news_under_website_and_pages_right_below_menu(): void
    {
        $this->signInAs('Content Editor');

        $this->get('/admin/projects')->assertSeeInOrder(['Website', 'Projects', 'News &amp; Events', 'Team members', 'Menu', 'Pages', 'Locations'], false)
            ->assertDontSee('Sliders'); // the separate list of sliders is gone: sliders are sections of pages, projects and news
    }

    // ---- the form ----------------------------------------------------------------------------------------------------

    public function test_the_form_has_three_tabs_with_the_old_fields_and_help_texts(): void
    {
        $this->signInAs('Admin');
        $p = $this->aProject();

        $html = $this->get("/admin/projects/{$p->id}/edit")->assertOk()
            ->assertSee('data-tab="basics"', false)->assertSee('data-tab="card-seo"', false)->assertSee('data-tab="page-content"', false)
            ->assertSee('Web address: /projects/your-slug. If you change it later the old address is redirected automatically.')
            ->assertSee('Project website (optional)')->assertSee('Map position (home page map)')
            ->assertSee('For example 23.8005. In Google Maps, right-click the place and click the numbers to copy them.')
            ->assertSee('Published (visible on the website)')->assertSee('Show &quot;Sold out&quot; on the card', false)
            ->assertSee('Publish from')->assertSee('Leave empty to publish at once.')
            ->assertSee('Lower numbers come first. You can also drag rows in the project list.')
            ->assertSee('Card image (square works best)')->assertSee('Shown in the project list and in &quot;Explore more projects&quot;.', false)
            ->assertSee('Search engines and sharing')->assertSee('Empty = &quot;Project name | address&quot;.', false)
            ->assertSee('Social share image')
            ->assertSee('Sections (in page order)')->assertSee('Add, remove and drag sections. Empty values are hidden on the website.')
            ->assertSee('Platinum (full-screen hero, amenities slider)')
            ->getContent();

        // every kind of section can be added
        foreach (ProjectSections::TYPES as $type) {
            $this->assertStringContainsString('data-add-block="'.$type.'"', $html);
        }
        // every picture picker (card image, share image, the pictures inside the section templates) uploads to the projects folder
        preg_match_all('/data-directory="([^"]*)"/', $html, $directories);
        $this->assertGreaterThan(10, count($directories[1]));
        $this->assertSame(['projects'], array_values(array_unique($directories[1])));
    }

    public function test_the_new_project_form_starts_with_a_hero_and_an_at_a_glance_section(): void
    {
        $this->signInAs('Admin');
        $this->aStatus();
        $this->aLocation();

        $html = $this->get('/admin/projects/create')->assertOk()->getContent();
        $live = preg_replace('#<template.*?</template>#s', '', $html);

        preg_match_all('/data-block-type="([a-z_]+)"/', $live, $types);
        $this->assertSame(['banner', 'overview'], $types[1]);
        $this->assertStringContainsString('value="At A Glance"', $live);
        $this->assertMatchesRegularExpression('/<option value="platinum"\s+selected/', $live);
        $this->assertMatchesRegularExpression('/<option value="residential"\s+selected/', $live);

        // an existing project does not get them added
        $p = $this->aProject(['sections' => []]);
        $edit = preg_replace('#<template.*?</template>#s', '', $this->get("/admin/projects/{$p->id}/edit")->getContent());
        $this->assertStringNotContainsString('data-block-type=', $edit);
    }

    public function test_a_new_project_is_created_from_its_form_with_the_default_sections(): void
    {
        $this->signInAs('Content Editor');
        $status = $this->aStatus();
        $location = $this->aLocation();
        $this->frontendListens();

        $this->submitCreateForm('projects', fn (array $input) => [
            'name' => 'Helix Tower', 'slug' => 'helix-tower', 'status_id' => (string) $status->id, 'location_id' => (string) $location->id,
        ] + $input)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

        $p = Project::firstWhere('slug', 'helix-tower');
        $this->assertSame('Helix Tower', $p->name);
        $this->assertSame('platinum', $p->layout);
        $this->assertSame('residential', $p->project_type);
        $this->assertTrue($p->is_published);
        $this->assertFalse($p->sold_out);
        $this->assertSame(0, $p->sort_order);
        $this->assertNull($p->published_at);
        $this->assertSame(['banner', 'overview'], array_column($p->sections, 'type'));
        $this->assertSame('At A Glance', $p->sections[1]['data']['title']);
        $this->assertSame([], $p->sections[1]['data']['stats']);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $p->sections[0]['id']);
        $this->assertSiteTold('projects');
        $this->get('/admin/projects')->assertSee('Project created.');
    }

    public function test_a_project_is_created_with_every_field_and_section_type(): void
    {
        $this->signInAs('Admin');
        $status = $this->aStatus();
        $location = $this->aLocation();

        $payload = [
            'name' => 'Helix', 'slug' => 'helix', 'status_id' => $status->id, 'location_id' => $location->id,
            'project_type' => 'commercial', 'layout' => 'commercial', 'address' => 'Road 1, Gulshan', 'microsite_link' => 'https://helix.test',
            'lat' => '23.8005', 'lng' => '90.4183', 'is_published' => '1', 'sold_out' => '1', 'published_at' => '2030-01-02T09:30', 'sort_order' => '7',
            'thumbnail' => 'projects/thumb.jpg', 'seo_title' => 'Helix | Gulshan', 'seo_description' => 'About Helix', 'og_image' => 'projects/og.jpg',
            'sections' => collect($this->sections())->mapWithKeys(fn ($s, $i) => ['n'.$i => ['type' => $s['type'], 'id' => '', 'data' => $this->formData($s['data'])]])->all(),
        ];

        $this->post('/admin/projects', $payload)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

        $p = Project::firstWhere('slug', 'helix');
        $this->assertSame('commercial', $p->project_type);
        $this->assertSame('commercial', $p->layout);
        $this->assertSame(23.8005, $p->lat);
        $this->assertSame(90.4183, $p->lng);
        $this->assertTrue($p->sold_out);
        $this->assertSame(7, $p->sort_order);
        $this->assertSame('2030-01-02 09:30:00', $p->published_at->format('Y-m-d H:i:s'));
        $this->assertSame(['path' => 'projects/thumb.jpg'], $p->thumbnail);
        $this->assertSame(['path' => 'projects/og.jpg'], $p->og_image);
        $this->assertSame(ProjectSections::TYPES, array_column($p->sections, 'type'));
        $this->assertEquals(array_column($this->sections(), 'data'), array_column($p->sections, 'data'));
        $this->assertCount(9, array_unique(array_column($p->sections, 'id')));
    }

    /** Turns saved data into what a form posts: pictures are plain paths, lists have row keys. */
    // ---- the search engine text of a new project -----------------------------------------------------------------

    public function test_the_seo_fields_of_the_new_project_form_follow_the_name_and_address(): void
    {
        $this->signInAs('Admin');
        $this->aStatus();
        $this->aLocation();

        // the browser reads these templates: each {field} is the name="" of an input of the same form
        $create = $this->get('/admin/projects/create')->assertOk()->getContent();
        $this->assertStringContainsString('data-autofill="{name} | {address}"', $create);
        $this->assertStringContainsString('data-autofill="{name} at {address}."', $create);
        $this->assertStringContainsString('data-operation="create"', $create);
        $this->assertStringContainsString('Made from the name and address when you add a project', $create);
    }

    public function test_a_new_project_gets_its_seo_text_from_the_name_and_address(): void
    {
        $this->signInAs('Content Editor');
        $status = $this->aStatus();
        $location = $this->aLocation();

        $this->submitCreateForm('projects', fn (array $input) => [
            'name' => 'Helix Tower', 'slug' => 'helix-tower', 'address' => 'Plot 02, Road 90, North Gulshan',
            'status_id' => (string) $status->id, 'location_id' => (string) $location->id,
        ] + $input)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

        $p = Project::firstWhere('slug', 'helix-tower');
        $this->assertSame('Helix Tower | Plot 02, Road 90, North Gulshan', $p->seo_title);
        $this->assertSame('Helix Tower at Plot 02, Road 90, North Gulshan.', $p->seo_description);
    }

    public function test_a_seo_text_the_person_typed_is_kept_on_a_new_project(): void
    {
        $this->signInAs('Content Editor');
        $status = $this->aStatus();
        $location = $this->aLocation();

        $this->submitCreateForm('projects', fn (array $input) => [
            'name' => 'Helix Tower', 'slug' => 'helix-tower', 'address' => 'Plot 02', 'seo_title' => 'My own title',
            'status_id' => (string) $status->id, 'location_id' => (string) $location->id,
        ] + $input)->assertSessionHasNoErrors();

        $p = Project::firstWhere('slug', 'helix-tower');
        $this->assertSame('My own title', $p->seo_title);                  // typed: kept
        $this->assertSame('Helix Tower at Plot 02.', $p->seo_description); // not typed: made
    }

    public function test_without_an_address_there_is_no_seo_text_to_make(): void
    {
        $this->signInAs('Content Editor');
        $status = $this->aStatus();
        $location = $this->aLocation();

        $this->submitCreateForm('projects', fn (array $input) => [
            'name' => 'Helix Tower', 'slug' => 'helix-tower', 'address' => '   ',
            'status_id' => (string) $status->id, 'location_id' => (string) $location->id,
        ] + $input)->assertSessionHasNoErrors();

        $p = Project::firstWhere('slug', 'helix-tower');
        $this->assertNull($p->seo_title);       // empty = the website uses "Project name | address" itself
        $this->assertNull($p->seo_description); // empty = the website uses the "At a glance" text
    }

    public function test_a_long_name_and_address_make_a_seo_text_that_fits_its_fields(): void
    {
        $this->signInAs('Content Editor');
        $status = $this->aStatus();
        $location = $this->aLocation();

        $this->submitCreateForm('projects', fn (array $input) => [
            'name' => str_repeat('N', 150), 'slug' => 'long-one', 'address' => str_repeat('A', 250),
            'status_id' => (string) $status->id, 'location_id' => (string) $location->id,
        ] + $input)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

        $p = Project::firstWhere('slug', 'long-one');
        $this->assertSame(160, mb_strlen($p->seo_title));
        $this->assertSame(300, mb_strlen($p->seo_description));
        $this->assertStringStartsWith(str_repeat('N', 150).' | AAAA', $p->seo_title);
    }

    public function test_an_existing_project_never_gets_a_seo_text_made_for_it(): void
    {
        $this->signInAs('Content Editor');
        $p = $this->aProject(['address' => 'Plot 02']);

        $this->submitEditForm('projects', $p->id, function (array $input) {
            $input['name'] = 'Renamed Tower';

            return $input;
        })->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertNull($p->seo_title);       // only a new project gets the text, and the person can empty it later
        $this->assertNull($p->seo_description);
    }

    private function formData(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_array($value) && isset($value['path'])) {
                $out[$key] = $value['path'];
            } elseif (is_array($value) && array_is_list($value) && $value !== [] && is_array($value[0]) && isset($value[0]['path'])) {
                $out[$key] = array_column($value, 'path'); // a list of pictures
            } elseif (is_array($value) && array_is_list($value)) {
                $out[$key] = collect($value)->mapWithKeys(fn ($row, $i) => ['i'.$i => is_array($row) ? $this->formData($row) : $row])->all();
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    public function test_saving_an_untouched_project_keeps_every_section_as_it_was(): void
    {
        $this->signInAs('Content Editor');
        $sections = $this->sections();
        $p = $this->aProject([
            'sections' => $sections, 'thumbnail' => ['path' => 'projects/thumb.jpg'], 'og_image' => ['path' => 'projects/og.jpg'], 'lat' => 23.8016415, 'lng' => 90.41552,
            'address' => 'Plot 4/1', 'microsite_link' => 'https://helix.test', 'seo_title' => 'SEO', 'seo_description' => 'Describe', 'sold_out' => true, 'sort_order' => 13,
            'published_at' => '2024-01-02 21:42:09',
        ]);
        $before = $p->fresh()->getAttributes();

        $this->submitEditForm('projects', $p->id)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

        $after = $p->fresh();
        $this->assertEquals($sections, $after->sections);
        $this->assertEquals(json_decode($before['thumbnail'], true), $after->thumbnail);
        $this->assertSame($before['published_at'], $after->getAttributes()['published_at'], 'the seconds of the publish date stay');
        foreach (['name', 'slug', 'layout', 'project_type', 'status_id', 'location_id', 'address', 'microsite_link', 'lat', 'lng', 'sold_out', 'is_published', 'sort_order', 'seo_title', 'seo_description', 'og_image'] as $column) {
            $this->assertEquals($before[$column], $after->getAttributes()[$column], "{$column} changed");
        }

        $saved = $after->sections;
        $this->submitEditForm('projects', $p->id)->assertRedirect('/admin/projects');
        $this->assertSame($saved, $p->fresh()->sections);
    }

    public function test_a_project_without_sections_can_be_saved(): void
    {
        $this->signInAs('Content Editor');
        $p = $this->aProject(['sections' => null]);

        $this->submitEditForm('projects', $p->id)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

        $this->assertSame([], $p->fresh()->sections);
    }

    public function test_editing_changes_only_what_was_edited(): void
    {
        $this->signInAs('Content Editor');
        $p = $this->aProject(['sections' => $this->sections(), 'published_at' => '2024-01-02 21:42:09', 'sort_order' => 4]);

        $this->submitEditForm('projects', $p->id, function (array $input) {
            $input['name'] = 'Renamed Tower';
            $input['is_published'] = '0';
            $input['sections']['i0']['data']['title'] = 'A new hero title';
            $input['sections']['i1']['data']['stats']['i0']['subtitle'] = 'G + 14';
            unset($input['sections']['i2']);                                                         // the big text strip goes
            $input['sections']['i3']['data']['items'] = array_reverse($input['sections']['i3']['data']['items'], true); // amenities in another order
            $input['sections']['i4']['data']['images'] = ['projects/g2.jpg', 'projects/g1.jpg'];     // gallery: another picture first
            $input['sections']['n1x'] = ['type' => 'vr', 'id' => '', 'data' => ['title' => 'Second VR', 'image' => '', 'button_label' => '', 'button_url' => '']];
            $input['sections'] = ['i8' => $input['sections']['i8']] + $input['sections'];            // the form section moves to the top

            return $input;
        })->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame('Renamed Tower', $p->name);
        $this->assertFalse($p->is_published);
        $this->assertSame(4, $p->sort_order);
        $this->assertSame('2024-01-02 21:42:09', $p->published_at->format('Y-m-d H:i:s'));
        $types = array_column($p->sections, 'type');
        $this->assertSame('contact_form', $types[0]);
        $this->assertNotContains('text_block', $types);
        $this->assertCount(9, $types);
        $this->assertSame('vr', end($types));
        $byType = array_column($p->sections, 'data', 'type');
        $this->assertSame('A new hero title', $byType['banner']['title']);
        $this->assertSame('G + 14', $byType['overview']['stats'][0]['subtitle']);
        $this->assertSame(['Pool', 'Gym'], array_column($byType['amenities']['items'], 'text'));
        $this->assertSame([['path' => 'projects/g2.jpg'], ['path' => 'projects/g1.jpg']], $byType['gallery']['images']);
        $this->assertSame('s-banner', array_column($p->sections, 'id')[1]); // ids stay with their sections
        $this->assertTrue(array_is_list($p->sections), 'the sections are stored as a list, not as an object keyed by the row keys');
    }

    public function test_the_publish_date_changes_when_it_is_edited_and_can_be_cleared(): void
    {
        $this->signInAs('Admin');
        $p = $this->aProject(['published_at' => '2024-01-02 21:42:09']);

        $this->submitEditForm('projects', $p->id, fn (array $input) => ['published_at' => '2025-03-04T05:06'] + $input)->assertRedirect('/admin/projects');
        $this->assertSame('2025-03-04 05:06:00', $p->fresh()->published_at->format('Y-m-d H:i:s'));

        $this->submitEditForm('projects', $p->id, fn (array $input) => ['published_at' => ''] + $input)->assertRedirect('/admin/projects');
        $this->assertNull($p->fresh()->published_at);
    }

    public function test_a_new_slug_leaves_a_301_from_the_old_address(): void
    {
        $this->signInAs('Admin');
        $p = $this->aProject(['slug' => 'gulshan-tower']);

        $this->submitEditForm('projects', $p->id, fn (array $input) => ['slug' => 'gulshan-tower-2'] + $input)->assertRedirect('/admin/projects');
        $this->assertDatabaseHas('redirects', ['from_path' => '/projects/gulshan-tower', 'to_url' => '/projects/gulshan-tower-2', 'status_code' => 301]);

        $this->submitEditForm('projects', $p->id, fn (array $input) => ['name' => 'Renamed'] + $input)->assertRedirect('/admin/projects');
        $this->assertSame(1, Redirect::count()); // editing other fields adds none

        // a second change keeps one hop: the first rule now points to the newest address
        $this->submitEditForm('projects', $p->id, fn (array $input) => ['slug' => 'gulshan-tower-3'] + $input)->assertRedirect('/admin/projects');
        $this->assertDatabaseHas('redirects', ['from_path' => '/projects/gulshan-tower', 'to_url' => '/projects/gulshan-tower-3']);
        $this->assertDatabaseHas('redirects', ['from_path' => '/projects/gulshan-tower-2', 'to_url' => '/projects/gulshan-tower-3']);

        // going back to an old address removes the rule that pointed away from it
        $this->submitEditForm('projects', $p->id, fn (array $input) => ['slug' => 'gulshan-tower'] + $input)->assertRedirect('/admin/projects');
        $this->assertDatabaseMissing('redirects', ['from_path' => '/projects/gulshan-tower']);
    }

    // ---- validation --------------------------------------------------------------------------------------------------

    public function test_the_basic_fields_are_checked(): void
    {
        $this->signInAs('Admin');
        $other = $this->aProject(['slug' => 'taken']);
        $p = $this->aProject();

        $this->submitEditForm('projects', $p->id, fn (array $input) => [
            'name' => '', 'slug' => 'taken', 'status_id' => '', 'location_id' => '9999', 'project_type' => 'villa', 'layout' => 'tower',
            'address' => str_repeat('a', 256), 'microsite_link' => 'not a link', 'lat' => '91', 'lng' => '-181', 'sort_order' => 'first',
            'published_at' => 'someday', 'seo_title' => str_repeat('t', 161), 'seo_description' => str_repeat('d', 301),
            'thumbnail' => '../x.jpg', 'og_image' => '/etc/passwd',
        ] + $input)->assertSessionHasErrors([
            'name', 'slug', 'status_id', 'location_id', 'project_type', 'layout', 'address', 'microsite_link', 'lat', 'lng', 'sort_order',
            'published_at', 'seo_title', 'seo_description', 'thumbnail', 'og_image',
        ]);

        $this->submitEditForm('projects', $p->id, fn (array $input) => ['slug' => 'Not A Slug!'] + $input)->assertSessionHasErrors('slug');
        $this->submitEditForm('projects', $p->id, fn (array $input) => ['name' => str_repeat('n', 161)] + $input)->assertSessionHasErrors('name');
        $this->submitEditForm('projects', $p->id, fn (array $input) => ['slug' => $p->slug, 'lat' => '90', 'lng' => '-180'] + $input)->assertSessionHasNoErrors(); // the edges are fine
        $this->assertSame('taken', $other->fresh()->slug);
    }

    public function test_creating_needs_the_required_fields(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/projects', [])->assertSessionHasErrors(['name', 'slug', 'status_id', 'location_id', 'project_type', 'layout']);
        $this->assertSame(0, Project::count());
    }

    public function test_errors_land_on_the_section_and_the_row_they_belong_to(): void
    {
        $this->signInAs('Admin');
        $p = $this->aProject(['sections' => $this->sections()]);

        $this->submitEditForm('projects', $p->id, function (array $input) {
            $input['sections']['i2']['data']['text'] = '';                                   // big text strip: text is required
            $input['sections']['i1']['data']['stats']['i0']['title'] = '';                   // numbers row: label is required
            $input['sections']['i3']['data']['items']['i0']['icon'] = '';                    // amenity: icon is required
            $input['sections']['i3']['data']['items']['i1']['icon'] = 'custom-unknown';      // ... and must be a known icon
            $input['sections']['i3']['data']['items']['i1']['text'] = '';                    // ... with a text
            $input['sections']['i5']['data']['items']['i0']['url'] = 'not a link';           // video: a web address
            $input['sections']['i5']['data']['button_url'] = 'nope';
            $input['sections']['i6']['data']['button_url'] = 'nope';                         // vr
            $input['sections']['i7']['data']['button_url'] = 'nope';                         // location
            $input['sections']['i4']['data']['images'] = ['../x.jpg'];                       // gallery: a path inside the public folder

            return $input;
        })->assertRedirect()->assertSessionHasErrors([
            'sections.i2.data.text', 'sections.i1.data.stats.i0.title', 'sections.i3.data.items.i0.icon', 'sections.i3.data.items.i1.icon',
            'sections.i3.data.items.i1.text', 'sections.i5.data.items.i0.url', 'sections.i5.data.button_url', 'sections.i6.data.button_url',
            'sections.i7.data.button_url', 'sections.i4.data.images.0',
        ]);

        $this->assertEquals($this->sections(), $p->fresh()->sections);
    }

    public function test_a_failed_save_shows_the_typed_values_and_the_notice_again(): void
    {
        $this->signInAs('Admin');
        $p = $this->aProject(['sections' => $this->sections()]);

        $this->submitEditForm('projects', $p->id, function (array $input) {
            $input['name'] = '';
            $input['sections']['i0']['data']['title'] = 'Typed but not saved';

            return $input;
        })->assertSessionHasErrors('name');

        $this->get("/admin/projects/{$p->id}/edit")->assertOk()
            ->assertSee('Please fix the highlighted fields.')->assertSee('The name field is required.')
            ->assertSee('Typed but not saved');
    }

    // ---- delete ------------------------------------------------------------------------------------------------------

    public function test_a_project_is_deleted_from_its_edit_page_and_the_website_is_told(): void
    {
        $this->signInAs('Content Editor');
        $p = $this->aProject();
        $this->frontendListens();

        $this->get("/admin/projects/{$p->id}/edit")->assertSee('Delete project?')->assertSee('This cannot be undone.');
        $this->delete("/admin/projects/{$p->id}")->assertRedirect('/admin/projects');

        $this->assertNull(Project::find($p->id));
        $this->assertSiteTold('projects');
        $this->get('/admin/projects')->assertSee('Project deleted.');
    }

    public function test_several_projects_are_deleted_at_once(): void
    {
        $this->signInAs('Admin');
        $a = $this->aProject();
        $b = $this->aProject();
        $c = $this->aProject();

        $this->get('/admin/projects')->assertSee('Delete the selected projects?');
        $this->post('/admin/projects/bulk-delete', ['ids' => [$a->id, $b->id]])->assertRedirect('/admin/projects');

        $this->assertSame([$c->id], Project::pluck('id')->all());
        $this->get('/admin/projects')->assertSee('2 projects deleted.');
        $this->post('/admin/projects/bulk-delete', ['ids' => []])->assertSessionHas('admin.toasts');
    }

    public function test_saving_a_project_tells_the_website(): void
    {
        $this->signInAs('Admin');
        $p = $this->aProject();
        $this->frontendListens();

        $this->submitEditForm('projects', $p->id)->assertRedirect('/admin/projects');
        $this->assertSiteTold('projects');
    }
}
