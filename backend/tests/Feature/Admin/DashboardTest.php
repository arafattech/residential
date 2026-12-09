<?php

namespace Tests\Feature\Admin;

use App\Admin\Access;
use App\Admin\Dashboard\Charts\Donut;
use App\Admin\Dashboard\Charts\LineChart;
use App\Admin\Dashboard\Dashboard;
use App\Admin\Dashboard\Widgets\LeadsByProject;
use App\Admin\Dashboard\Widgets\LeadsBySource;
use App\Admin\Dashboard\Widgets\LeadsByStatus;
use App\Admin\Dashboard\Widgets\LeadsOverTime;
use App\Admin\Dashboard\Widgets\LeadStats;
use App\Admin\Dashboard\Widgets\ProjectsByStatus;
use App\Admin\Dashboard\Widgets\SiteStats;
use App\Admin\Dashboard\Widgets\TeamPerformance;
use App\Admin\Support\DashboardRange;
use App\Models\Customer;
use App\Models\FormSubmission;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\NewsPost;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\User;
use App\Support\Crm;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** The dashboard: who sees which widgets, the period in the address, and the numbers (checked against rows made here). */
class DashboardTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    /** every widget of the page */
    private const ALL = [
        'lead-stats', 'site-stats', 'leads-over-time', 'leads-by-status', 'leads-by-source', 'leads-by-project',
        'team-performance', 'recent-leads', 'due-follow-ups', 'latest-applications', 'projects-by-status',
    ];

    private const SALES = [
        'lead-stats', 'leads-over-time', 'leads-by-status', 'leads-by-source', 'leads-by-project',
        'team-performance', 'recent-leads', 'due-follow-ups',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Super Admin', 'Admin', 'Sales Manager', 'Sales Agent', 'Content Editor'] as $role) {
            Access::role($role); // a built-in role with the permissions it starts with
        }
        // a fixed "today" (a Tuesday): the default period is 9 Nov - 8 Dec 2026, the one before it 10 Oct - 8 Nov
        Carbon::setTestNow('2026-12-08 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- helpers ------------------------------------------------------------------------------------------------

    /** Make a row without the model events (round-robin owner, activity log, website cache ...). */
    private function make(string $model, array $attributes): mixed
    {
        return $model::withoutEvents(fn () => $model::create($attributes));
    }

    private function lead(array $o = []): Lead
    {
        return $this->make(Lead::class, $o + ['type' => 'contact', 'name' => 'Lead', 'status' => 'new', 'created_at' => '2026-12-05 10:00:00', 'updated_at' => '2026-12-05 10:00:00']);
    }

    /** @return list<string> keys of the widgets on the page */
    private function widgetsOnPage(): array
    {
        preg_match_all('/data-widget="([a-z-]+)"/', $this->get('/admin')->assertOk()->getContent(), $m);

        return $m[1];
    }

    /** @return array<string, int|string> label => number of the stat cards of a widget */
    private function stats(string $widget, ?DashboardRange $range = null, ?User $user = null): array
    {
        $data = (new $widget)->data($range ?? DashboardRange::make(null), $user ?? auth()->user());

        return collect($data['stats'])->mapWithKeys(fn ($s) => [$s->label => $s->value])->all();
    }

    private function agent(string $name, string $role = 'Sales Agent'): User
    {
        return $this->makeUser($role, ['name' => $name]);
    }

    // ---- access and widgets per role -----------------------------------------------------------------------------

    public function test_guests_go_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_the_widgets_are_found_without_registering_them(): void
    {
        $keys = array_map(fn ($w) => $w->key(), app(Dashboard::class)->all());

        $this->assertSame(self::ALL, $keys);
        $this->assertSame(range(1, 11), array_map(fn ($w) => $w->sort(), app(Dashboard::class)->all()));
        foreach (app(Dashboard::class)->all() as $widget) {
            $this->assertTrue(view()->exists($widget->view()), $widget->view().' is missing');
        }
    }

    public static function roles(): array
    {
        return [
            'super admin' => ['Super Admin', self::ALL],
            'admin' => ['Admin', self::ALL],
            'sales manager' => ['Sales Manager', self::SALES],
            'sales agent' => ['Sales Agent', array_values(array_diff(self::SALES, ['team-performance']))],
            'content editor' => ['Content Editor', []],
        ];
    }

    /** @dataProvider roles */
    public function test_every_role_gets_the_widgets_of_the_old_dashboard(string $role, array $expected): void
    {
        $this->signInAs($role);

        $this->assertSame($expected, $this->widgetsOnPage());
    }

    public function test_a_person_without_widgets_gets_a_friendly_page_and_no_period_picker(): void
    {
        $this->signInAs('Content Editor');

        $this->get('/admin')->assertOk()->assertSee('Nothing to show here yet')->assertDontSee('Date range');
    }

    public function test_the_sales_roles_do_not_see_website_numbers_or_applications(): void
    {
        $this->make(JobApplication::class, ['name' => 'Rina Applicant', 'email' => 'rina@example.com', 'cv_path' => 'cv.pdf', 'job_title' => 'Engineer']);
        $this->signInAs('Sales Manager');

        $this->get('/admin')->assertOk()->assertDontSee('Rina Applicant')->assertDontSee('Website ·')->assertDontSee('Projects on the website');
    }

    // ---- the period ---------------------------------------------------------------------------------------------

    public static function periods(): array
    {
        // key => [from, to, previous from, previous to, label]
        return [
            'today' => ['today', '2026-12-08 00:00:00', '2026-12-08 23:59:59', '2026-12-07 00:00:00', '2026-12-07 23:59:59', 'Today'],
            'yesterday' => ['yesterday', '2026-12-07 00:00:00', '2026-12-07 23:59:59', '2026-12-06 00:00:00', '2026-12-06 23:59:59', 'Yesterday'],
            'last 7 days' => ['last_7', '2026-12-02 00:00:00', '2026-12-08 23:59:59', '2026-11-25 00:00:00', '2026-12-01 23:59:59', 'Last 7 days · 2 Dec – 8 Dec 2026'],
            'last 30 days' => ['last_30', '2026-11-09 00:00:00', '2026-12-08 23:59:59', '2026-10-10 00:00:00', '2026-11-08 23:59:59', 'Last 30 days · 9 Nov – 8 Dec 2026'],
            'this month' => ['this_month', '2026-12-01 00:00:00', '2026-12-08 23:59:59', '2026-11-23 00:00:00', '2026-11-30 23:59:59', 'This month · 1 Dec – 8 Dec 2026'],
            'last month' => ['last_month', '2026-11-01 00:00:00', '2026-11-30 23:59:59', '2026-10-02 00:00:00', '2026-10-31 23:59:59', 'Last month · 1 Nov – 30 Nov 2026'],
            'this quarter' => ['this_quarter', '2026-10-01 00:00:00', '2026-12-08 23:59:59', '2026-07-24 00:00:00', '2026-09-30 23:59:59', 'This quarter · 1 Oct – 8 Dec 2026'],
            'this year' => ['this_year', '2026-01-01 00:00:00', '2026-12-08 23:59:59', '2025-01-24 00:00:00', '2025-12-31 23:59:59', 'This year · 1 Jan – 8 Dec 2026'],
            'all time' => ['all', '2000-01-01 00:00:00', '2026-12-08 23:59:59', null, null, 'All time'],
        ];
    }

    /** @dataProvider periods */
    public function test_a_preset_period_has_its_dates_the_period_before_and_its_label(string $key, string $from, string $to, ?string $prevFrom, ?string $prevTo, string $label): void
    {
        $range = DashboardRange::make(['range' => $key]);

        $this->assertSame($from, $range->from->toDateTimeString());
        $this->assertSame($to, $range->to->toDateTimeString());
        $this->assertSame($prevFrom, $range->prevFrom?->toDateTimeString());
        $this->assertSame($prevTo, $range->prevTo?->toDateTimeString());
        $this->assertSame($label, $range->label);

        $this->signInAs('Super Admin');
        $this->get('/admin?range='.$key)->assertOk()->assertSee($label)->assertSee('Leads · '.$label, false);
    }

    public function test_the_default_period_is_the_last_30_days(): void
    {
        $this->signInAs('Super Admin');

        $this->get('/admin')->assertOk()->assertSee('Last 30 days · 9 Nov – 8 Dec 2026');
        $this->assertEquals(DashboardRange::make(null)->toArray(), DashboardRange::make(['range' => 'last_30'])->toArray());
        $this->assertSame(['today', 'yesterday', 'last_7', 'last_30', 'this_month', 'last_month', 'this_quarter', 'this_year', 'all', 'custom'], array_keys(DashboardRange::PRESETS));
    }

    public function test_a_custom_range_uses_the_two_days_and_swaps_them_when_they_are_the_wrong_way_round(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin?range=custom&from=2026-11-01&to=2026-11-10')->assertOk()->assertSee('Custom range · 1 Nov – 10 Nov 2026');
        $this->get('/admin?range=custom&from=2026-11-10&to=2026-11-01')->assertOk()->assertSee('Custom range · 1 Nov – 10 Nov 2026');
        $this->get('/admin?range=custom&from=2026-11-05&to=2026-11-05')->assertOk()->assertSee('Custom range · 5 Nov')->assertDontSee('5 Nov – 5 Nov');

        $range = DashboardRange::make(['range' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-10']);
        $this->assertSame('2026-11-01 00:00:00', $range->from->toDateTimeString());
        $this->assertSame('2026-11-10 23:59:59', $range->to->toDateTimeString());
        // the period before is the same number of days (10) right before it
        $this->assertSame('2026-10-22 00:00:00', $range->prevFrom->toDateTimeString());
        $this->assertSame('2026-10-31 23:59:59', $range->prevTo->toDateTimeString());
    }

    public function test_the_old_class_forgave_bad_dates_and_so_does_this_one(): void
    {
        $this->assertSame('Last 30 days · 9 Nov – 8 Dec 2026', DashboardRange::make(['range' => 'custom'])->label === 'Custom range · 9 Nov – 8 Dec 2026' ? 'Last 30 days · 9 Nov – 8 Dec 2026' : 'unexpected');
        $custom = DashboardRange::make(['range' => 'custom', 'from' => 'not a date', 'to' => null]);
        $this->assertSame('2026-11-09 00:00:00', $custom->from->toDateTimeString());
        $this->assertSame('2026-12-08 23:59:59', $custom->to->toDateTimeString());
        $this->assertSame('Last 30 days · 9 Nov – 8 Dec 2026', DashboardRange::make(['range' => 'last_30'])->label);
        $this->assertSame(Carbon::parse('2026-11-09')->toDateString(), DashboardRange::make(['range' => 'nonsense'])->from->toDateString());
    }

    public function test_a_custom_range_needs_both_days_and_none_may_be_in_the_future(): void
    {
        $this->signInAs('Admin');
        $default = 'Last 30 days · 9 Nov – 8 Dec 2026';

        // nothing chosen: the page shows the default period and says what is missing, with the picker open
        $this->get('/admin?range=custom')->assertOk()
            ->assertSee($default)->assertSee('Choose the first day.')->assertSee('Choose the last day.')
            ->assertSee('Date range');
        $this->assertMatchesRegularExpression('/<details class="menu period-menu"\s+open\s*>/', $this->get('/admin?range=custom')->getContent());

        $this->get('/admin?range=custom&from=2026-12-20&to=2026-12-25')->assertOk()
            ->assertSee($default)->assertSee('The first day cannot be in the future.')->assertSee('The last day cannot be in the future.');

        $this->get('/admin?range=custom&from=garbage&to=2026-12-01')->assertOk()->assertSee('Enter a valid date.')->assertSee($default);
        $this->get('/admin?range=nonsense')->assertOk()->assertSee('Choose one of the periods in the list.')->assertSee($default);
        // someone playing with the address (a list instead of a text) never breaks the page
        $this->get('/admin?range[]=x&from[]=y')->assertOk()->assertSee($default);

        // a good period shows no message and the picker stays closed
        $this->get('/admin?range=last_7')->assertOk()->assertDontSee('Choose the first day.');
        $this->assertDoesNotMatchRegularExpression('/<details class="menu period-menu"[^>]*\sopen/', $this->get('/admin?range=last_7')->getContent());
    }

    public function test_the_picker_offers_every_period_and_keeps_what_was_chosen(): void
    {
        $this->signInAs('Super Admin');

        $html = $this->get('/admin?range=custom&from=2026-11-01&to=2026-11-10')->getContent();
        foreach (DashboardRange::PRESETS as $key => $name) {
            $this->assertStringContainsString('<option value="'.$key.'"'.($key === 'custom' ? ' selected' : '').'>'.$name.'</option>', preg_replace('/\s+>/', '>', $html));
        }
        $this->assertStringContainsString('value="2026-11-01"', $html);
        $this->assertStringContainsString('value="2026-11-10"', $html);
        $this->assertStringContainsString('max="2026-12-08"', $html);
        $this->assertStringContainsString('Date range', $html);
        $this->assertStringContainsString('All numbers, charts and lists on this page follow the period you choose.', $html);
    }

    public function test_the_trend_text_of_a_number_card(): void
    {
        $this->assertSame(['All time', '', 'gray'], DashboardRange::trend(5, null));
        $this->assertSame(['New (nothing in the period before)', '', 'gray'], DashboardRange::trend(5, 0));
        $this->assertSame(['No change', '', 'gray'], DashboardRange::trend(0, 0));
        $this->assertSame(['Same as the period before', '', 'gray'], DashboardRange::trend(10, 10));
        $this->assertSame(['50% more than before (4)', 'trend-up', 'success'], DashboardRange::trend(6, 4));
        $this->assertSame(['50% less than before (4)', 'trend-down', 'danger'], DashboardRange::trend(2, 4));
        // more of something bad is red, less of it is green
        $this->assertSame(['50% more than before (4)', 'trend-up', 'danger'], DashboardRange::trend(6, 4, upIsGood: false));
        $this->assertSame(['50% less than before (4)', 'trend-down', 'success'], DashboardRange::trend(2, 4, upIsGood: false));
    }

    // ---- numbers ------------------------------------------------------------------------------------------------

    /** The data every number test shares (see the comments for what lands where). */
    private function seedLeads(): array
    {
        $a = $this->agent('Agent A');
        $b = $this->agent('Agent B');
        $m = $this->agent('Manager M', 'Sales Manager');
        $p1 = $this->make(Project::class, ['slug' => 'p1', 'name' => 'Project One']);
        $p2 = $this->make(Project::class, ['slug' => 'p2', 'name' => 'Project Two']);

        // in the default period (9 Nov - 8 Dec): 1, 2, 3, 6
        $this->lead(['name' => 'L1 new', 'assigned_to' => $a->id, 'project_id' => $p1->id, 'created_at' => '2026-12-05 10:00:00', 'updated_at' => '2026-12-05 10:00:00']);
        $this->lead(['name' => 'L2 won', 'type' => 'client', 'status' => 'won', 'assigned_to' => $a->id, 'project_id' => $p1->id, 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-03 09:00:00']);
        $this->lead(['name' => 'L3 lost', 'type' => 'landowner', 'status' => 'lost', 'assigned_to' => $b->id, 'project_id' => $p2->id, 'created_at' => '2026-11-20 10:00:00', 'updated_at' => '2026-11-25 09:00:00']);
        // the period before (10 Oct - 8 Nov): 4, 5
        $this->lead(['name' => 'L4 before', 'assigned_to' => $a->id, 'created_at' => '2026-10-20 10:00:00', 'updated_at' => '2026-10-20 10:00:00']);
        $this->lead(['name' => 'L5 before won', 'status' => 'won', 'assigned_to' => $b->id, 'created_at' => '2026-10-25 10:00:00', 'updated_at' => '2026-10-26 10:00:00']);
        // nobody owns it, in the period
        $this->lead(['name' => 'L6 free', 'type' => 'career', 'status' => 'contacted', 'created_at' => '2026-12-07 10:00:00', 'updated_at' => '2026-12-07 10:00:00']);
        // long ago, still open
        $this->lead(['name' => 'L7 old', 'status' => 'negotiation', 'assigned_to' => $a->id, 'created_at' => '2025-01-01 10:00:00', 'updated_at' => '2025-01-01 10:00:00']);

        $l1 = Lead::firstWhere('name', 'L1 new');
        // follow-ups: due today (A), late (B), tomorrow (A) | done, in 4 days, no date
        $this->make(LeadTask::class, ['lead_id' => $l1->id, 'user_id' => $a->id, 'title' => 'Call today', 'due_at' => '2026-12-08 10:00:00']);
        $this->make(LeadTask::class, ['lead_id' => $l1->id, 'user_id' => $b->id, 'title' => 'Late call', 'due_at' => '2026-12-07 10:00:00']);
        $this->make(LeadTask::class, ['lead_id' => $l1->id, 'user_id' => $a->id, 'title' => 'Tomorrow call', 'due_at' => '2026-12-09 10:00:00']);
        $this->make(LeadTask::class, ['lead_id' => $l1->id, 'user_id' => $a->id, 'title' => 'Done call', 'due_at' => '2026-12-08 09:00:00', 'done_at' => '2026-12-08 09:30:00']);
        $this->make(LeadTask::class, ['lead_id' => $l1->id, 'user_id' => $a->id, 'title' => 'Far call', 'due_at' => '2026-12-12 10:00:00']);
        $this->make(LeadTask::class, ['lead_id' => $l1->id, 'user_id' => $a->id, 'title' => 'No date']);

        return compact('a', 'b', 'm', 'p1', 'p2');
    }

    public function test_the_lead_numbers_of_an_admin(): void
    {
        $this->seedLeads();
        $admin = $this->signInAs('Admin');

        $stats = $this->stats(LeadStats::class, null, $admin);
        $this->assertSame(['New leads' => 4, 'Won' => 1, 'Lost' => 1, 'Win rate' => '50%', 'Open leads' => 4, 'Follow-ups due' => 2], $stats);

        $cards = collect((new LeadStats)->data(DashboardRange::make(null), $admin)['stats'])->keyBy('label');
        $this->assertSame('100% more than before (2)', $cards['New leads']->description);
        $this->assertSame('trend-up', $cards['New leads']->icon);
        $this->assertSame('success', $cards['New leads']->color);
        $this->assertSame($cards['Won']->description === '0% less than before (1)' ? 'x' : 'Same as the period before', $cards['Won']->description);
        $this->assertSame('1 won of 2 closed', $cards['Win rate']->description);
        $this->assertSame('success', $cards['Win rate']->color);
        $this->assertSame('Not won or lost yet (right now)', $cards['Open leads']->description);
        $this->assertSame('Due today or overdue (right now)', $cards['Follow-ups due']->description);
        $this->assertSame('danger', $cards['Follow-ups due']->color);
        // only "New leads" has the small graph
        $this->assertCount(30, $cards['New leads']->chart);
        $this->assertSame(4, array_sum($cards['New leads']->chart));
        $this->assertNull($cards['Won']->chart);

        $this->get('/admin')->assertOk()->assertSee('100% more than before (2)')->assertSee('Follow-ups due')->assertSee('50%');
    }

    public function test_a_sales_agent_counts_only_the_leads_and_follow_ups_of_their_own(): void
    {
        $this->seedLeads();
        $agent = User::firstWhere('name', 'Agent A');

        $this->actingAs($agent);
        $stats = $this->stats(LeadStats::class, null, $agent);

        // own leads: L1, L2, L4, L7. In the period: L1, L2. Won: L2. Open: L1, L4, L7. Due: only the task of A due today.
        $this->assertSame(['New leads' => 2, 'Won' => 1, 'Lost' => 0, 'Win rate' => '100%', 'Open leads' => 3, 'Follow-ups due' => 1], $stats);

        $page = $this->get('/admin')->assertOk();
        $page->assertSee('L1 new')->assertSee('L2 won')->assertDontSee('L3 lost')->assertDontSee('L6 free')->assertDontSee('L5 before won');
        $page->assertSee('My follow-ups due')->assertSee('Call today')->assertSee('Tomorrow call')->assertDontSee('Late call')->assertDontSee('Far call')->assertDontSee('Done call');
        // an agent has no "Owner" column
        $page->assertDontSee('<th>Owner</th>', false);
    }

    public function test_the_follow_ups_due_in_two_days_are_listed_oldest_first_for_a_manager(): void
    {
        $this->seedLeads();
        $this->signInAs('Sales Manager');

        $html = $this->get('/admin')->assertOk()->assertSee('Follow-ups due (all)')->assertSee('<th>Owner</th>', false)->getContent();
        $this->assertLessThan(strpos($html, 'Call today'), strpos($html, 'Late call'));
        $this->assertLessThan(strpos($html, 'Tomorrow call'), strpos($html, 'Call today'));
        $this->assertStringNotContainsString('Far call', $html);
        $this->assertStringNotContainsString('Done call', $html);
        $this->assertStringNotContainsString('No date', $html);
        // like the old table: what is already past (it is 15:00 on 8 Dec) is red, what is still to come is amber
        $this->assertMatchesRegularExpression('/text-danger[^>]*>07 Dec 10:00/', $html);
        $this->assertMatchesRegularExpression('/text-danger[^>]*>08 Dec 10:00/', $html);
        $this->assertMatchesRegularExpression('/text-warning[^>]*>09 Dec 10:00/', $html);
    }

    public function test_the_numbers_follow_the_chosen_period(): void
    {
        $this->seedLeads();
        $admin = $this->signInAs('Admin');

        // the month before: L3 (created 20 Nov) lost on 25 Nov; the month before that holds L4 and L5
        $november = DashboardRange::make(['range' => 'last_month']);
        $this->assertSame(['New leads' => 1, 'Won' => 0, 'Lost' => 1, 'Win rate' => '0%', 'Open leads' => 4, 'Follow-ups due' => 2], $this->stats(LeadStats::class, $november, $admin));

        // "All time" has no period before, so no percentages
        $all = DashboardRange::make(['range' => 'all']);
        $cards = collect((new LeadStats)->data($all, $admin)['stats'])->keyBy('label');
        $this->assertSame(7, $cards['New leads']->value);
        $this->assertSame('All time', $cards['New leads']->description);
        $this->assertSame('', $cards['New leads']->icon);

        $this->get('/admin?range=all')->assertOk()->assertSee('Leads · All time');
    }

    public function test_the_pipeline_has_every_status_in_pipeline_order_and_the_agent_sees_only_their_own(): void
    {
        $this->seedLeads();
        $admin = $this->signInAs('Admin');

        $data = (new LeadsByStatus)->data(DashboardRange::make(null), $admin);
        $this->assertSame(array_keys(Crm::STATUSES), array_column($data['rows'], 'key'));
        $this->assertSame(['New', 'Contacted', 'Site visit', 'Negotiation', 'Won', 'Lost'], array_column($data['rows'], 'label'));
        $this->assertSame([1, 1, 0, 0, 1, 1], array_column($data['rows'], 'value'));
        $this->assertSame(4, $data['total']);

        $agent = User::firstWhere('name', 'Agent A');
        $mine = (new LeadsByStatus)->data(DashboardRange::make(null), $agent);
        $this->assertSame([1, 0, 0, 0, 1, 0], array_column($mine['rows'], 'value'));
    }

    public function test_leads_by_type_keep_their_colour_and_unknown_types_fold_into_other(): void
    {
        $this->seedLeads();
        // two types that Crm::TYPES does not know (old rows): they must share one grey "Other" slice, not take a colour
        $this->lead(['name' => 'Odd', 'type' => 'mystery', 'created_at' => '2026-12-06 10:00:00']);
        $this->lead(['name' => 'Odd too', 'type' => 'unheard-of', 'created_at' => '2026-12-06 11:00:00']);
        $admin = $this->signInAs('Admin');

        $data = (new LeadsBySource)->data(DashboardRange::make(null), $admin);
        $rows = collect($data['rows'])->keyBy('key');

        // in the period: L1 contact, L2 client, L3 landowner, L6 career, and the two odd ones
        $this->assertSame(6, $data['total']);
        $values = $rows->map(fn ($r) => $r['value'])->all();
        ksort($values);
        $this->assertSame(['career' => 1, 'client' => 1, 'contact' => 1, 'landowner' => 1, 'other' => 2], $values);
        // a type keeps the colour of its place in Crm::TYPES, whatever else is in the chart
        $this->assertSame(1, $rows['contact']['slot']);
        $this->assertSame(2, $rows['client']['slot']);
        $this->assertSame(3, $rows['landowner']['slot']);
        $this->assertSame(5, $rows['career']['slot']);
        // the unknown ones are one row, labelled "Other", at the end
        $this->assertSame('Other', $rows['other']['label']);
        $this->assertSame('other', $rows['other']['slot']);
        $this->assertSame('other', end($data['rows'])['key']);
        $this->assertFalse($rows->has('mystery'));

        // an agent counts only their own leads: L1 (contact) and L2 (client)
        $mine = (new LeadsBySource)->data(DashboardRange::make(null), User::firstWhere('name', 'Agent A'));
        $this->assertSame(['client' => 1, 'contact' => 1], collect($mine['rows'])->pluck('value', 'key')->sortKeys()->all());
    }

    public function test_the_top_projects_are_the_eight_with_most_leads_biggest_first(): void
    {
        $admin = $this->signInAs('Admin');
        foreach (range(1, 10) as $i) {
            $project = $this->make(Project::class, ['slug' => "proj-{$i}", 'name' => sprintf('Project %02d', $i)]);
            foreach (range(1, $i) as $n) {
                $this->lead(['name' => "L{$i}-{$n}", 'project_id' => $project->id]);
            }
        }
        $this->lead(['name' => 'No project']);

        $data = (new LeadsByProject)->data(DashboardRange::make(null), $admin);

        $this->assertCount(8, $data['rows']);
        $this->assertSame([10, 9, 8, 7, 6, 5, 4, 3], array_column($data['rows'], 'value'));
        $this->assertSame('Project 10', $data['rows'][0]['label']);
    }

    public function test_projects_on_the_website_by_status_count_only_published_projects(): void
    {
        $ongoing = $this->make(ProjectStatus::class, ['name' => 'Ongoing', 'slug' => 'ongoing', 'sort_order' => 1]);
        $done = $this->make(ProjectStatus::class, ['name' => 'Completed', 'slug' => 'completed', 'sort_order' => 2]);
        foreach (range(1, 3) as $i) {
            $this->make(Project::class, ['slug' => "on-{$i}", 'name' => "On {$i}", 'status_id' => $ongoing->id, 'is_published' => true]);
        }
        $this->make(Project::class, ['slug' => 'done', 'name' => 'Done', 'status_id' => $done->id, 'is_published' => true]);
        $this->make(Project::class, ['slug' => 'draft', 'name' => 'Draft', 'status_id' => $done->id, 'is_published' => false]);
        $this->make(Project::class, ['slug' => 'later', 'name' => 'Later', 'status_id' => $done->id, 'is_published' => true, 'published_at' => '2026-12-20 00:00:00']);
        $this->make(Project::class, ['slug' => 'no-status', 'name' => 'No status', 'is_published' => true]);
        $admin = $this->signInAs('Admin');

        $data = (new ProjectsByStatus)->data(DashboardRange::make(null), $admin);

        $this->assertSame([['Ongoing', 3, 1], ['Completed', 1, 2]], array_map(fn ($r) => [$r['label'], $r['value'], $r['slot']], $data['rows']));
        $this->assertSame(4, $data['total']);
        $this->get('/admin?range=today')->assertOk()->assertSee('Projects on the website (now)')->assertSee('donut-ring', false);
    }

    public function test_the_website_numbers(): void
    {
        $status = $this->make(ProjectStatus::class, ['name' => 'Ongoing', 'slug' => 'ongoing', 'sort_order' => 1]);
        $this->make(Project::class, ['slug' => 'a', 'name' => 'A', 'status_id' => $status->id, 'sold_out' => true, 'is_featured' => true]);
        $this->make(Project::class, ['slug' => 'b', 'name' => 'B', 'status_id' => $status->id, 'is_featured' => true]);
        $this->make(Project::class, ['slug' => 'c', 'name' => 'C', 'status_id' => $status->id, 'is_published' => false, 'sold_out' => true]);

        foreach (['2026-12-01', '2026-12-02', '2026-10-20'] as $d) {
            $this->make(FormSubmission::class, ['form_key' => 'contact', 'payload' => [], 'created_at' => "{$d} 10:00:00", 'updated_at' => "{$d} 10:00:00"]);
        }
        $this->make(JobApplication::class, ['name' => 'N', 'email' => 'n@example.com', 'cv_path' => 'x.pdf', 'created_at' => '2026-12-03 10:00:00', 'updated_at' => '2026-12-03 10:00:00']);
        $this->make(Customer::class, ['name' => 'C1', 'created_at' => '2026-12-04 10:00:00', 'updated_at' => '2026-12-04 10:00:00']);
        $this->make(Customer::class, ['name' => 'C2', 'created_at' => '2026-12-05 10:00:00', 'updated_at' => '2026-12-05 10:00:00']);
        $this->make(NewsPost::class, ['slug' => 'n1', 'title' => 'N1', 'is_published' => true, 'published_at' => '2026-12-02 00:00:00']);
        $this->make(NewsPost::class, ['slug' => 'n2', 'title' => 'N2', 'is_published' => true, 'published_at' => '2026-01-02 00:00:00']);
        $this->make(NewsPost::class, ['slug' => 'n3', 'title' => 'N3', 'is_published' => false, 'published_at' => '2026-12-02 00:00:00']);
        $this->make(JobListing::class, ['slug' => 'j1', 'position' => 'J1', 'is_open' => true]);
        $this->make(JobListing::class, ['slug' => 'j2', 'position' => 'J2', 'is_open' => false]);
        $admin = $this->signInAs('Admin');

        $cards = collect((new SiteStats)->data(DashboardRange::make(null), $admin)['stats'])->keyBy('label');

        $this->assertSame(2, $cards['Form submissions']->value);
        $this->assertSame('100% more than before (1)', $cards['Form submissions']->description);
        $this->assertSame(1, $cards['Job applications']->value);
        $this->assertSame('New (nothing in the period before)', $cards['Job applications']->description);
        $this->assertSame(2, $cards['New customers']->value);
        $this->assertSame(2, $cards['Projects on the website']->value);
        $this->assertSame('1 sold out · 2 featured', $cards['Projects on the website']->description);
        $this->assertSame(1, $cards['News published']->value);
        $this->assertSame('2 on the website in total', $cards['News published']->description);
        $this->assertSame(1, $cards['Open jobs']->value);
        $this->assertSame('Careers page, right now', $cards['Open jobs']->description);
        $this->assertCount(30, $cards['Form submissions']->chart);
        $this->assertSame(2, array_sum($cards['Form submissions']->chart));
        $this->assertNull($cards['New customers']->chart);
    }

    public function test_the_team_table_counts_per_person_and_sorts_by_leads_received(): void
    {
        $data = $this->seedLeads();
        $admin = $this->signInAs('Admin');

        $rows = (new TeamPerformance)->data(DashboardRange::make(null), $admin)['rows'];

        // A: got L1, L2 | won L2 | open L1, L4, L7.  B: got L3 | lost L3 | open L5 is won, so none.  M: nothing
        $this->assertSame(['Agent A', 'Agent B', 'Manager M'], array_column($rows, 'name'));
        $this->assertSame([2, 1, 0], array_column($rows, 'got'));
        $this->assertSame([1, 0, 0], array_column($rows, 'won'));
        $this->assertSame([0, 1, 0], array_column($rows, 'lost'));
        $this->assertSame([3, 0, 0], array_column($rows, 'open'));
        $this->assertSame(['100%', '0%', '—'], array_column($rows, 'rate'));
        $this->get('/admin')->assertOk()->assertSee('Sales team in this period')->assertSee('Leads received');
    }

    public function test_the_job_applications_of_the_period_are_listed_for_admins_with_a_link(): void
    {
        $this->make(JobApplication::class, ['name' => 'Inside', 'email' => 'in@example.com', 'cv_path' => 'x.pdf', 'job_title' => 'Site engineer', 'status' => 'shortlisted', 'created_at' => '2026-12-03 10:00:00', 'updated_at' => '2026-12-03 10:00:00']);
        $this->make(JobApplication::class, ['name' => 'Outside', 'email' => 'out@example.com', 'cv_path' => 'x.pdf', 'created_at' => '2026-01-03 10:00:00', 'updated_at' => '2026-01-03 10:00:00']);
        $this->signInAs('Admin');
        $id = JobApplication::firstWhere('name', 'Inside')->id;

        $this->get('/admin')->assertOk()->assertSee('Job applications in this period')
            ->assertSee('Inside')->assertSee('Site engineer')->assertSee('Shortlisted')->assertDontSee('Outside')
            ->assertSee('/admin/job-applications/'.$id.'/edit', false);
        $this->get('/admin?range=this_year')->assertOk()->assertSee('Outside');
    }

    public function test_the_empty_states_have_the_old_texts(): void
    {
        $this->signInAs('Super Admin');

        $this->get('/admin')->assertOk()
            ->assertSee('No leads in this period')->assertSee('Nothing due')->assertSee('No applications in this period')->assertSee('No sales people yet');
    }

    // ---- tables: page, page size, search, links ----------------------------------------------------------------------

    public function test_the_recent_leads_show_five_rows_ten_on_request_and_open_the_edit_page(): void
    {
        // 11 to 22 Nov: all inside the default period
        foreach (range(1, 12) as $i) {
            $this->lead(['name' => sprintf('Person %02d', $i), 'created_at' => sprintf('2026-11-%02d 10:00:00', $i + 10)]);
        }
        $this->signInAs('Admin');
        $newest = Lead::firstWhere('name', 'Person 12');

        // five per page, newest first, "Open" goes to the lead
        $page = $this->get('/admin')->assertOk();
        $page->assertSee('Person 12')->assertSee('Person 08')->assertDontSee('Person 07');
        $page->assertSee('/admin/leads/'.$newest->id.'/edit', false)->assertSee('Showing 1 to 5 of 12');

        $this->get('/admin?recent_leads_page=2')->assertOk()->assertSee('Person 07')->assertSee('Person 03')->assertDontSee('Person 08')->assertSee('Showing 6 to 10 of 12');
        $this->get('/admin?recent_leads_per=10')->assertOk()->assertSee('Person 03')->assertDontSee('Person 02')->assertSee('Showing 1 to 10 of 12');
        // a page size that is not on offer is ignored
        $this->get('/admin?recent_leads_per=500')->assertOk()->assertSee('Showing 1 to 5 of 12');
        // the page and the period travel together
        $this->get('/admin?range=last_7&recent_leads_page=2')->assertOk()->assertSee('range=last_7', false);
    }

    public function test_the_recent_leads_can_be_searched_by_name_and_percent_signs_are_plain_text(): void
    {
        $this->lead(['name' => 'Alice Rahman']);
        $this->lead(['name' => 'Bob Karim']);
        $this->lead(['name' => '100% Real']);
        $this->signInAs('Admin');

        $this->get('/admin?recent_leads_q=rahman')->assertOk()->assertSee('Alice Rahman')->assertDontSee('Bob Karim');
        $this->get('/admin?recent_leads_q=%25')->assertOk()->assertSee('100% Real')->assertDontSee('Alice Rahman');
        $this->get('/admin?recent_leads_q=nobody')->assertOk()->assertSee('No leads match your search');
    }

    public function test_the_follow_up_table_shows_ten_rows_by_default(): void
    {
        $agent = $this->agent('Agent A');
        $lead = $this->lead(['assigned_to' => $agent->id]);
        foreach (range(1, 12) as $i) {
            $this->make(LeadTask::class, ['lead_id' => $lead->id, 'user_id' => $agent->id, 'title' => sprintf('Task %02d', $i), 'due_at' => sprintf('2026-12-%02d 08:00:00', min($i, 9))]);
        }
        $this->actingAs($agent);

        $this->get('/admin')->assertOk()->assertSee('Showing 1 to 10 of 12')->assertSee('Open lead');
        $this->get('/admin?due_follow_ups_per=5')->assertOk()->assertSee('Showing 1 to 5 of 12');
    }

    public function test_names_from_the_database_are_escaped(): void
    {
        $project = $this->make(Project::class, ['slug' => 'x', 'name' => '<b>Bold</b> project']);
        $this->lead(['name' => '<script>alert(1)</script>', 'project_id' => $project->id]);
        $this->signInAs('Admin');

        $this->get('/admin')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<b>Bold</b>', false)->assertSee('&lt;b&gt;Bold&lt;/b&gt; project', false);
    }

    // ---- charts -------------------------------------------------------------------------------------------------

    public static function chartPeriods(): array
    {
        return [
            'today' => ['today', 'day', 1],
            'yesterday' => ['yesterday', 'day', 1],
            'last 7 days' => ['last_7', 'day', 7],
            'last 30 days' => ['last_30', 'day', 30],
            'this month' => ['this_month', 'day', 8],
            'last month' => ['last_month', 'day', 30],
            'this quarter' => ['this_quarter', 'week', 11],   // 1 Oct (a Thursday) back to Monday 28 Sep, to 8 Dec
            'this year' => ['this_year', 'month', 12],
            'all time' => ['all', 'month', 24],               // from the oldest lead (Jan 2025) to Dec 2026
        ];
    }

    /** @dataProvider chartPeriods */
    public function test_the_line_chart_has_one_value_per_label_in_every_period(string $key, string $unit, int $points): void
    {
        $this->seedLeads();
        $admin = $this->signInAs('Admin');

        $data = (new LeadsOverTime)->data(DashboardRange::make(['range' => $key]), $admin);

        $this->assertSame($unit, $data['unit']);
        $this->assertCount($points, $data['labels']);
        foreach ($data['series'] as $series) {
            $this->assertCount($points, $series['data']);
        }
        $this->assertSame(['New leads', 'Won'], array_column($data['series'], 'label'));
        // the seed has leads in every period but "today"; an empty period gets a sentence, not a flat line
        $page = $this->get('/admin?range='.$key)->assertOk();
        if (array_sum(array_map('array_sum', array_column($data['series'], 'data'))) === 0) {
            $page->assertDontSee('viz-svg', false)->assertSee('No leads in this period');
        } else {
            $page->assertSee('viz-svg', false);
        }
    }

    public function test_the_line_chart_counts_new_leads_by_day_and_won_leads_by_the_day_they_were_closed(): void
    {
        $this->seedLeads();
        $admin = $this->signInAs('Admin');

        $data = (new LeadsOverTime)->data(DashboardRange::make(null), $admin);
        $days = array_combine($data['labels'], $data['series'][0]['data']);
        $won = array_combine($data['labels'], $data['series'][1]['data']);

        $this->assertSame('9 Nov', $data['labels'][0]);
        $this->assertSame('8 Dec', $data['labels'][29]);
        $this->assertSame(1, $days['5 Dec']);
        $this->assertSame(1, $days['1 Dec']);
        $this->assertSame(1, $days['20 Nov']);
        $this->assertSame(1, $days['7 Dec']);
        $this->assertSame(4, array_sum($days));
        // L2 was won on 3 Dec
        $this->assertSame(1, $won['3 Dec']);
        $this->assertSame(1, array_sum($won));
    }

    public function test_both_lines_share_the_same_days_also_for_all_time(): void
    {
        // the lead was won years later: its line must still start where the first lead starts
        $this->lead(['name' => 'Old lead', 'status' => 'won', 'created_at' => '2025-03-10 10:00:00', 'updated_at' => '2026-12-01 10:00:00']);
        $this->lead(['name' => 'Newer lead', 'created_at' => '2025-09-10 10:00:00']);
        $admin = $this->signInAs('Admin');

        $data = (new LeadsOverTime)->data(DashboardRange::make(['range' => 'all']), $admin);

        $this->assertSame('Mar 2025', $data['labels'][0]);
        $this->assertSame('Dec 2026', end($data['labels']));
        $this->assertCount(count($data['labels']), $data['series'][1]['data']);
        $this->assertSame(1, array_sum($data['series'][1]['data']));
        $this->assertSame(1, $data['series'][1]['data'][array_search('Dec 2026', $data['labels'])]);
    }

    public function test_the_window_switches_from_days_to_weeks_to_months_at_45_and_200_days(): void
    {
        $this->signInAs('Admin');
        $query = Lead::query();
        $unit = fn (int $days) => DashboardRange::make(['range' => 'custom', 'from' => Carbon::now()->subDays($days - 1)->toDateString(), 'to' => '2026-12-08'])->window($query, 'created_at')[1];

        $this->assertSame('day', $unit(45));
        $this->assertSame('week', $unit(46));
        $this->assertSame('week', $unit(200));
        $this->assertSame('month', $unit(201));
    }

    /** The old Filament method, kept here as the reference the new counting must agree with. */
    private function oldSeries($query, string $column, array $r): array
    {
        $from = $r['from'];
        $to = $r['to'];
        if ($r['key'] === 'all') {
            $first = (clone $query)->min($column);
            $from = $first ? Carbon::parse($first)->startOfDay() : $to->copy()->subDays(29)->startOfDay();
        }
        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $unit = $days <= 45 ? 'day' : ($days <= 200 ? 'week' : 'month');
        $dates = (clone $query)->whereBetween($column, [$from, $to])->pluck($column);
        $buckets = [];
        $cursor = match ($unit) {
            'day' => $from->copy()->startOfDay(), 'week' => $from->copy()->startOfWeek(), default => $from->copy()->startOfMonth(),
        };
        while ($cursor->lte($to)) {
            $buckets[$cursor->format('Y-m-d')] = ['label' => $unit === 'month' ? $cursor->format('M Y') : $cursor->format('j M'), 'n' => 0];
            $cursor = match ($unit) {
                'day' => $cursor->copy()->addDay(), 'week' => $cursor->copy()->addWeek(), default => $cursor->copy()->addMonth(),
            };
        }
        foreach ($dates as $d) {
            $k = match ($unit) {
                'day' => $d->format('Y-m-d'), 'week' => $d->copy()->startOfWeek()->format('Y-m-d'), default => $d->copy()->startOfMonth()->format('Y-m-d'),
            };
            if (isset($buckets[$k])) {
                $buckets[$k]['n']++;
            }
        }

        return ['labels' => array_column($buckets, 'label'), 'data' => array_column($buckets, 'n')];
    }

    public function test_counting_in_the_database_gives_the_same_series_as_the_old_method(): void
    {
        mt_srand(7);
        foreach (range(1, 160) as $i) {
            $created = Carbon::now()->subDays(mt_rand(0, 700))->setTime(mt_rand(0, 23), mt_rand(0, 59), mt_rand(0, 59));
            $this->lead(['name' => "R{$i}", 'status' => ['new', 'won', 'lost'][mt_rand(0, 2)], 'created_at' => $created, 'updated_at' => $created->copy()->addDays(mt_rand(0, 40))->min(Carbon::now())]);
        }
        // rows on the edges of a day
        $this->lead(['name' => 'Edge start', 'created_at' => '2026-12-02 00:00:00', 'updated_at' => '2026-12-02 00:00:00']);
        $this->lead(['name' => 'Edge end', 'created_at' => '2026-12-08 23:59:59', 'updated_at' => '2026-12-08 23:59:59']);
        $this->lead(['name' => 'Edge before', 'created_at' => '2026-12-01 23:59:59', 'updated_at' => '2026-12-01 23:59:59']);

        $checked = 0;
        foreach (array_keys(DashboardRange::PRESETS) as $key) {
            $range = DashboardRange::make($key === 'custom' ? ['range' => 'custom', 'from' => '2026-03-03', 'to' => '2026-10-17'] : ['range' => $key]);
            foreach ([['created_at', Lead::query()], ['updated_at', Lead::query()->where('status', 'won')]] as [$column, $query]) {
                $this->assertSame($this->oldSeries($query, $column, $range->toArray()), $range->series($query, $column), "{$key} / {$column}");
                $checked++;
            }
        }
        $this->assertSame(20, $checked);
    }

    public function test_the_line_chart_shapes(): void
    {
        $chart = LineChart::make(['a', 'b', 'c'], [
            ['key' => 'x', 'label' => 'X', 'data' => [0, 5, 10], 'slot' => 1, 'area' => true],
            ['key' => 'y', 'label' => 'Y', 'data' => [0, 0, 1], 'slot' => 2],
        ]);

        // whole numbers only, from 0, with room above the highest value
        $this->assertSame(['0', '2', '4', '6', '8', '10'], array_column($chart['yTicks'], 'label'));
        $this->assertSame([100.0, 80.0, 60.0, 40.0, 20.0, 0.0], array_column($chart['yTicks'], 'y'));
        $this->assertSame('M0 100 L50 50 L100 0', $chart['series'][0]['line']);
        $this->assertSame('M0 100 L50 50 L100 0 L100 100 L0 100 Z', $chart['series'][0]['fill']);
        $this->assertNull($chart['series'][1]['fill']);
        $this->assertSame(['x' => 100.0, 'y' => 0.0, 'value' => 10], $chart['series'][0]['end']);
        $this->assertCount(3, $chart['hover']);
        $this->assertSame([5, 0], $chart['hover'][1]['values']);

        // a tiny number does not touch the top, nothing at all still has an axis
        $this->assertSame([3, 1], LineChart::scale(0));
        $this->assertSame([3, 1], LineChart::scale(1));
        $this->assertSame([8, 2], LineChart::scale(7));
        $this->assertSame([15, 5], LineChart::scale(12));
        $this->assertSame([100, 20], LineChart::scale(100));
        $this->assertSame([10000, 2000], LineChart::scale(10000));

        // one point: a dot, no line
        $one = LineChart::make(['only'], [['key' => 'x', 'label' => 'X', 'data' => [4], 'slot' => 1, 'area' => true]]);
        $this->assertNull($one['series'][0]['line']);
        $this->assertNull($one['series'][0]['fill']);
        $this->assertSame(50.0, $one['series'][0]['end']['x']);

        // at most seven dates under a long axis, the first and the last among them
        $labels = array_map(fn ($i) => "d{$i}", range(1, 45));
        $long = LineChart::make($labels, [['key' => 'x', 'label' => 'X', 'data' => array_fill(0, 45, 1), 'slot' => 1]]);
        $this->assertLessThanOrEqual(8, count($long['xTicks']));
        $this->assertSame('first', $long['xTicks'][0]['edge']);
        $this->assertSame('last', end($long['xTicks'])['edge']);
    }

    public function test_the_donut_slices_fill_the_ring_with_a_small_gap_and_fold_the_extra_parts(): void
    {
        $rows = [
            ['key' => 'a', 'label' => 'A', 'value' => 3, 'slot' => 1],
            ['key' => 'b', 'label' => 'B', 'value' => 1, 'slot' => 2],
            ['key' => 'c', 'label' => 'C', 'value' => 0, 'slot' => 3],
        ];
        $ring = Donut::make($rows, 4);
        $circumference = 2 * M_PI * $ring['radius'];

        $this->assertCount(2, $ring['slices']);          // a part of zero draws nothing
        $this->assertSame([75, 25], array_column($ring['slices'], 'share'));
        [$dashA] = explode(' ', $ring['slices'][0]['dash']);
        $this->assertEqualsWithDelta($circumference * .75 - 2, (float) $dashA, 0.01);
        $this->assertEqualsWithDelta(-1.0, $ring['slices'][0]['offset'], 0.01);

        $folded = Donut::fold([
            ['key' => 'a', 'label' => 'A', 'value' => 3, 'slot' => 1],
            ['key' => 'x', 'label' => 'X', 'value' => 2, 'slot' => 'other'],
            ['key' => 'y', 'label' => 'Y', 'value' => 1, 'slot' => 'other'],
        ]);
        $this->assertSame([['A', 3], ['Other', 3]], array_map(fn ($r) => [$r['label'], $r['value']], $folded));
    }

    public function test_charts_have_a_text_alternative_and_a_table(): void
    {
        $this->seedLeads();
        $this->signInAs('Admin');

        $html = $this->get('/admin')->assertOk()->getContent();

        // the line chart: title + description for screen readers, the same numbers as a table
        $this->assertStringContainsString('role="img" aria-labelledby="lot-title lot-desc"', $html);
        $this->assertStringContainsString('New leads: 4 in total', $html);
        $this->assertStringContainsString('View as a table', $html);
        // the bars are a list with the numbers as text, the donut has a title, a description and a list
        $this->assertStringContainsString('<ul class="hbars" aria-label="Pipeline (by status)">', $html);
        $this->assertStringContainsString('aria-labelledby="donut-leads-by-source-t donut-leads-by-source-d"', $html);
        $this->assertStringContainsString('class="donut-legend"', $html);
        // responsive: every chart scales with its box
        $this->assertStringContainsString('viewBox="0 0 100 100" preserveAspectRatio="none"', $html);
        $this->assertStringContainsString('viewBox="0 0 120 120"', $html);
        // the page loads its own style and script, and uses no chart library
        $this->assertStringContainsString('admin-ui/dashboard.css', $html);
        $this->assertStringContainsString('admin-ui/dashboard.js', $html);
        $this->assertStringNotContainsString('chart.js', strtolower($html));
        $this->assertStringNotContainsString('livewire', strtolower($html));
    }

    public function test_the_dashboard_makes_a_fixed_number_of_queries_however_much_data_there_is(): void
    {
        $this->seedLeads();
        foreach (range(1, 30) as $i) {
            $this->lead(['name' => "Many {$i}", 'created_at' => '2026-12-04 10:00:00']);
        }
        $this->signInAs('Super Admin');
        $this->get('/admin')->assertOk(); // warms what is cached after the first request (roles, permissions)

        \DB::enableQueryLog();
        $this->get('/admin')->assertOk();
        $queries = count(\DB::getQueryLog());

        // 60 more, newer than most of the rest and with an owner and a project like the leads shown the first time
        // (Laravel does not ask for owners or projects when none of the rows shown has one)
        $owner = User::firstWhere('name', 'Agent A');
        $project = Project::firstWhere('slug', 'p1');
        foreach (range(1, 60) as $i) {
            $this->lead(['name' => "More {$i}", 'created_at' => '2026-12-06 10:00:00', 'assigned_to' => $owner->id, 'project_id' => $project->id]);
        }
        \DB::flushQueryLog();
        $this->get('/admin')->assertOk();

        // no query per lead (owners and projects are eager loaded): the count does not grow with the rows ...
        $this->assertSame($queries, count(\DB::getQueryLog()));
        // ... and it stays small for a page with eleven widgets
        $this->assertLessThanOrEqual(45, $queries);
    }
}
