<?php

namespace Tests\Feature\Admin;

use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

class TeamMembersTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    private function member(array $attributes = []): TeamMember
    {
        static $n = 0;
        $n++;

        return TeamMember::create($attributes + [
            'slug' => 'member-'.$n, 'name' => 'Member '.$n, 'designation' => 'DIRECTOR', 'group' => 'board',
            'is_featured' => false, 'is_published' => true, 'sort_order' => $n,
        ]);
    }

    private function valid(array $override = []): array
    {
        return $override + ['name' => 'A B', 'slug' => 'a-b', 'designation' => 'CHAIRMAN', 'group' => 'senior', 'sort_order' => 3];
    }

    public function test_the_list_shows_title_group_and_switches(): void
    {
        $this->signInAs('Content Editor');
        $this->member(['name' => 'Jasmine', 'group' => 'board', 'designation' => 'DIRECTOR']);
        $this->member(['name' => 'Habibul', 'group' => 'senior', 'designation' => 'CEO', 'is_featured' => true]);

        $this->get('/admin/team-members')->assertOk()
            ->assertSee('Jasmine')->assertSee('DIRECTOR')->assertSee('Board')->assertSee('Senior')
            ->assertSee('Featured')->assertSee('Published')->assertSee('Reorder');
        $this->get('/admin/team-members?search=habi')->assertSee('Habibul')->assertDontSee('Jasmine');
    }

    public function test_the_list_follows_the_sort_order(): void
    {
        $this->signInAs('Admin');
        $this->member(['name' => 'Third', 'sort_order' => 3]);
        $this->member(['name' => 'First', 'sort_order' => 1]);
        $this->member(['name' => 'Second', 'sort_order' => 2]);

        $this->get('/admin/team-members')->assertSeeInOrder(['First', 'Second', 'Third']);
    }

    public function test_create_uses_the_defaults_and_cleans_the_biography(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin/team-members/create')->assertOk()
            ->assertSee('Which row of the Our Team page the person appears in.')
            ->assertSee('Lower numbers come first.')
            ->assertSee('Photo (portrait, about 4:5)')
            ->assertSee('Featured (large row at the top of the group)');

        $this->post('/admin/team-members', $this->valid([
            'image' => 'team/photo.jpg',
            'bio' => '<p onclick="x()">Hello <b>there</b></p><script>alert(1)</script>',
            'is_published' => '1',
        ]))->assertRedirect('/admin/team-members');

        $m = TeamMember::firstWhere('slug', 'a-b');
        $this->assertSame('senior', $m->group);
        $this->assertSame(['path' => 'team/photo.jpg'], $m->image);
        $this->assertTrue($m->is_published);
        $this->assertFalse($m->is_featured);
        $this->assertStringContainsString('Hello', $m->bio);
        $this->assertStringNotContainsString('script', $m->bio);
        $this->assertStringNotContainsString('onclick', $m->bio);
        $this->get('/admin/team-members')->assertSee('Team member created.');
    }

    public function test_update_saves_the_changes(): void
    {
        $this->signInAs('Admin');
        $m = $this->member(['name' => 'A B', 'slug' => 'a-b', 'designation' => 'DIRECTOR']);

        $this->put("/admin/team-members/{$m->id}", $this->valid(['designation' => 'CHAIRMAN', 'is_featured' => '1']))->assertRedirect('/admin/team-members');

        $m->refresh();
        $this->assertSame('CHAIRMAN', $m->designation);
        $this->assertTrue($m->is_featured);
        $this->get('/admin/team-members')->assertSee('Team member saved.');
    }

    public function test_the_edit_page_is_filled_with_the_saved_values(): void
    {
        $this->signInAs('Admin');
        $m = $this->member([
            'name' => 'Mr Khondoker', 'slug' => 'mr-khondoker', 'designation' => 'MANAGING DIRECTOR', 'group' => 'senior', 'sort_order' => 4,
            'image' => ['id' => 1, 'alt' => 'MD', 'path' => 'cms/images/md.jpg'], 'bio' => '<p>Biography text</p>', 'is_featured' => true,
        ]);

        $this->get("/admin/team-members/{$m->id}/edit")->assertOk()
            ->assertSee('value="Mr Khondoker"', false)->assertSee('value="MANAGING DIRECTOR"', false)->assertSee('value="4"', false)
            ->assertSee('value="cms/images/md.jpg"', false)->assertSee('<option value="senior" selected>', false)
            ->assertSee('Biography text');
    }

    public function test_the_form_is_checked(): void
    {
        $this->signInAs('Admin');
        $this->member(['slug' => 'taken']);

        $this->from('/admin/team-members/create')->post('/admin/team-members', ['name' => '', 'slug' => '', 'group' => 'nobody'])
            ->assertRedirect('/admin/team-members/create')->assertSessionHasErrors(['name', 'slug', 'group']);
        $this->post('/admin/team-members', $this->valid(['slug' => 'taken']))->assertSessionHasErrors(['slug']);
        $this->post('/admin/team-members', $this->valid(['name' => str_repeat('n', 161), 'designation' => str_repeat('d', 161)]))->assertSessionHasErrors(['name', 'designation']);
        $this->post('/admin/team-members', $this->valid(['image' => '../secret.jpg']))->assertSessionHasErrors(['image']);
        $this->assertSame(1, TeamMember::count());
    }

    public function test_the_switches_in_the_list_save_at_once(): void
    {
        $this->signInAs('Admin');
        $m = $this->member(['is_featured' => false, 'is_published' => true]);

        $this->postJson("/admin/team-members/{$m->id}/toggle", ['field' => 'is_featured', 'value' => 1])->assertOk()->assertJsonPath('state', true);
        $this->postJson("/admin/team-members/{$m->id}/toggle", ['field' => 'is_published', 'value' => 0])->assertOk()->assertJsonPath('state', false);

        $m->refresh();
        $this->assertTrue($m->is_featured);
        $this->assertFalse($m->is_published);
        $this->postJson("/admin/team-members/{$m->id}/toggle", ['field' => 'name', 'value' => 1])->assertForbidden(); // only the switches
    }

    public function test_dragging_rows_saves_the_new_order(): void
    {
        $this->signInAs('Admin');
        $a = $this->member(['name' => 'Aaa']);
        $b = $this->member(['name' => 'Bbb']);
        $c = $this->member(['name' => 'Ccc']);

        $this->get('/admin/team-members?reorder=1')->assertOk()->assertSee('Done reordering')->assertSee('data-sortable-rows', false);
        $this->postJson('/admin/team-members/reorder', ['order' => [$c->id, $a->id, $b->id]])->assertOk();

        $this->assertSame([1, 2, 3], [$c->fresh()->sort_order, $a->fresh()->sort_order, $b->fresh()->sort_order]);
        $this->get('/admin/team-members')->assertSeeInOrder(['Ccc', 'Aaa', 'Bbb']);
    }

    public function test_delete_and_bulk_delete(): void
    {
        $this->signInAs('Admin');
        $a = $this->member();
        $b = $this->member();
        $c = $this->member();

        $this->delete("/admin/team-members/{$a->id}")->assertRedirect('/admin/team-members');
        $this->assertNull(TeamMember::find($a->id));
        $this->post('/admin/team-members/bulk-delete', ['ids' => [$b->id, $c->id]])->assertRedirect('/admin/team-members');
        $this->assertSame(0, TeamMember::count());
        $this->get('/admin/team-members')->assertSee('2 team members deleted.');
    }

    public function test_the_sales_team_cannot_open_it(): void
    {
        $this->signInAs('Sales Manager');

        $this->get('/admin/team-members')->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/team-members', $this->valid())->assertForbidden();
        $this->assertSame(0, TeamMember::count());
    }
}
