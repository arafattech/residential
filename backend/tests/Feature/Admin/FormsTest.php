<?php

namespace Tests\Feature\Admin;

use App\Admin\Form\Schema;
use App\Admin\Registry;
use App\Models\ContactForm;
use App\Models\FormSubmission;
use App\Models\Lead;
use App\Support\FormDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** The website forms (old Filament resource FormResource): their settings, the repeater of fields, and who may edit them. */
class FormsTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FormDefaults::install(); // contact, landowners, clients: the three forms the site starts with
    }

    /** What the browser posts for a new form (items are keyed like the browser keys them: i0, n12ab ...). */
    private function form(array $attributes = []): array
    {
        return $attributes + [
            'name' => 'Newsletter', 'key' => 'newsletter', 'lead_type' => 'contact', 'style' => 'underline', 'submit_label' => 'Join', 'is_active' => '1',
            'fields' => ['i0' => ['label' => 'Email', 'key' => 'email', 'type' => 'email', 'maps_to' => 'email', 'required' => '1', 'column' => 'left']],
        ];
    }

    /** Exactly what the edit page of a form shows, as the browser would post it back. */
    private function shown(ContactForm $form): array
    {
        return Schema::hydrate(app(Registry::class)->get('forms')->fields(), $form, 'edit');
    }

    private function sorted(array $fields): array
    {
        return array_map(function (array $field) {
            ksort($field);

            return $field;
        }, $fields);
    }

    // ---- list ---------------------------------------------------------------------------------------------------

    public function test_the_list_shows_name_key_lead_type_number_of_fields_and_the_active_switch(): void
    {
        $this->signInAs('Admin');

        $page = $this->get('/admin/forms')
            ->assertOk()
            ->assertSee('Forms')
            ->assertSee('New form')
            ->assertSee('Contact Us: Get in touch')->assertSee('landowners')->assertSee('clients')
            ->assertSee('Lead type')->assertSee('Fields')->assertSee('Active')
            ->assertSee('>landowner<', false)->assertSee('>client<', false)
            ->assertSee('data-field="is_active"', false);

        // the "Fields" column counts the fields of each form: 3, 6 and 4
        $this->assertMatchesRegularExpression('#data-col="field_count"[^>]*>\s*<span[^>]*>\s*3\s*</span>#', $page->getContent());
        $this->assertMatchesRegularExpression('#data-col="field_count"[^>]*>\s*<span[^>]*>\s*6\s*</span>#', $page->getContent());
        $this->assertMatchesRegularExpression('#data-col="field_count"[^>]*>\s*<span[^>]*>\s*4\s*</span>#', $page->getContent());
    }

    public function test_the_list_is_searched_by_name_and_starts_with_the_oldest_form(): void
    {
        $this->signInAs('Admin');

        $this->get('/admin/forms?search=Landowners')->assertSee('Landowners')->assertDontSee('Contact Us');
        $this->get('/admin/forms')->assertSeeInOrder(['Contact Us', 'Landowners', 'Clients']);
    }

    // ---- the form of a form -------------------------------------------------------------------------------------

    public function test_the_create_page_has_the_old_labels_and_starts_with_one_empty_field(): void
    {
        $this->signInAs('Admin');

        $page = $this->get('/admin/forms/create')
            ->assertOk()
            ->assertSee('New form')
            ->assertSee('Name (only you see this)')->assertSee('Short name')
            ->assertSee('Used inside the page. Do not change it for a form that is already on a page.')
            ->assertSee('Type of lead it creates')->assertSee('Look')
            ->assertSee('Lines (Contact Us)')->assertSee('Boxes in two columns (Landowners, Clients)')
            ->assertSee('Send an email to')
            ->assertSee('Empty = the email address in Site Settings (Landowners use the land email).')
            ->assertSee('Shown after a successful send.')
            ->assertSee('Active (visible and accepting messages)')
            ->assertSee('value="Submit"', false)
            ->assertSee('Fields (drag to reorder)')->assertSee('Add field')
            ->assertSee('Letters, numbers and _ only.')
            ->assertSee('Goes into the lead as')->assertSee('Added to the lead message')
            ->assertSee('Name, email and phone fill the lead columns so the sales team can search them.')
            ->assertSee('Column (box look)')->assertSee('Small hint under the label')
            ->assertSee('Short text')->assertSee('Phone number')->assertSee('Long text')
            ->assertSee('data-snake-target="fields[i0][key]"', false); // leaving the label fills the short name

        $this->assertSame(1, substr_count($page->getContent(), 'name="fields[i0][label]"'));
        $this->assertStringNotContainsString('name="fields[i1][label]"', $page->getContent());
    }

    public function test_the_edit_page_shows_every_field_of_the_form(): void
    {
        $this->signInAs('Admin');
        $landowners = ContactForm::firstWhere('key', 'landowners');

        $page = $this->get("/admin/forms/{$landowners->id}/edit")
            ->assertOk()
            ->assertSee('Edit form')
            ->assertSee('value="Land Address"', false)->assertSee('value="land_address"', false)
            ->assertSee('value="Full Address of the land"', false)
            ->assertSee('<option value="land_address" selected>Land address</option>', false)
            ->assertSee('<option value="box" selected>', false);

        foreach (range(0, 5) as $i) {
            $this->assertStringContainsString('name="fields[i'.$i.'][label]"', $page->getContent());
        }
        $this->assertStringNotContainsString('name="fields[i6][label]"', $page->getContent());
    }

    public function test_the_short_name_is_made_from_the_label_by_the_one_slug_endpoint(): void
    {
        $this->signInAs('Admin');

        $this->postJson('/admin/slug', ['text' => 'Contact Number', 'mode' => 'snake'])->assertOk()->assertJson(['value' => 'contact_number']);
        $this->postJson('/admin/slug', ['text' => 'Préferred Área', 'mode' => 'snake'])->assertOk()->assertJson(['value' => 'preferred_area']);
    }

    // ---- create / update / delete -------------------------------------------------------------------------------

    public function test_a_form_is_created_with_its_fields_in_the_order_they_were_sent(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/forms', $this->form([
            'success_message' => 'Thanks!', 'notify_email' => 'sales@example.com',
            'fields' => [
                'n7ab' => ['label' => 'Phone', 'key' => 'phone', 'type' => 'tel', 'maps_to' => 'phone', 'required' => '1', 'column' => 'right', 'placeholder' => '01XXXXXXXXX', 'hint' => 'We call you'],
                'i0' => ['label' => 'Budget', 'key' => 'budget', 'type' => 'text', 'maps_to' => '', 'column' => 'left'],
            ],
        ]))->assertRedirect('/admin/forms');

        $form = ContactForm::firstWhere('key', 'newsletter');
        $this->assertSame('Newsletter', $form->name);
        $this->assertSame('contact', $form->lead_type);
        $this->assertSame('underline', $form->style);
        $this->assertSame('Join', $form->submit_label);
        $this->assertSame('Thanks!', $form->success_message);
        $this->assertSame('sales@example.com', $form->notify_email);
        $this->assertTrue($form->is_active);
        // the stored shape is the one FormDefaults makes: all the keys, empty text for "nothing"
        $this->assertEquals([
            ['label' => 'Phone', 'key' => 'phone', 'type' => 'tel', 'maps_to' => 'phone', 'required' => true, 'column' => 'right', 'placeholder' => '01XXXXXXXXX', 'hint' => 'We call you'],
            ['label' => 'Budget', 'key' => 'budget', 'type' => 'text', 'maps_to' => '', 'required' => false, 'column' => 'left', 'placeholder' => '', 'hint' => ''],
        ], $form->fields);
        $this->assertSame(['phone', 'budget'], array_column($form->fields, 'key'));
        $this->get('/admin/forms')->assertSee('Form created.');
    }

    public function test_a_new_form_reaches_the_website_api(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/forms', $this->form())->assertRedirect('/admin/forms');

        $this->getJson('/api/v1/forms/newsletter')->assertOk()
            ->assertJsonPath('style', 'underline')->assertJsonPath('submit_label', 'Join')
            ->assertJsonPath('fields.0.key', 'email')->assertJsonPath('fields.0.type', 'email')->assertJsonPath('fields.0.required', true);
    }

    public function test_an_admin_can_add_a_field_to_a_form_and_it_reaches_the_api(): void
    {
        $this->signInAs('Admin');
        $form = ContactForm::firstWhere('key', 'clients');
        $values = $this->shown($form);
        $values['fields'][] = ['label' => 'Preferred area', 'key' => 'preferred_area', 'type' => 'text', 'maps_to' => '', 'required' => false, 'column' => 'left', 'placeholder' => '', 'hint' => ''];

        $this->put("/admin/forms/{$form->id}", $values)->assertRedirect('/admin/forms')->assertSessionHasNoErrors();

        $keys = collect($this->getJson('/api/v1/forms/clients')->json('fields'))->pluck('key');
        $this->assertTrue($keys->contains('preferred_area'));
        $this->assertSame(5, count($form->fresh()->fields));
        $this->get('/admin/forms')->assertSee('Form saved.');
    }

    public function test_a_field_that_is_not_mapped_still_ends_up_in_the_lead_message(): void
    {
        $this->signInAs('Admin');
        $form = ContactForm::firstWhere('key', 'clients');
        $values = $this->shown($form);
        $values['fields'][] = ['label' => 'Budget', 'key' => 'budget_range', 'type' => 'text', 'maps_to' => '', 'required' => false, 'column' => 'left', 'placeholder' => '', 'hint' => ''];
        $this->put("/admin/forms/{$form->id}", $values)->assertSessionHasNoErrors();

        Role::findOrCreate('Sales Agent', 'web'); // a new lead is handed to a sales agent, so the role has to exist
        $this->postJson('/api/v1/forms/clients/submit', ['name' => 'A', 'phone' => '01700000000', 'budget_range' => '2 crore'])->assertCreated();

        $this->assertStringContainsString('Budget: 2 crore', Lead::first()->message);
    }

    public function test_saving_a_form_without_touching_it_changes_nothing(): void
    {
        $this->signInAs('Admin');

        foreach (ContactForm::all() as $form) {
            $before = $form->only(['name', 'key', 'lead_type', 'style', 'submit_label', 'success_message', 'notify_email', 'is_active']);
            $fields = $form->fields;

            $this->put("/admin/forms/{$form->id}", $this->shown($form))->assertRedirect('/admin/forms')->assertSessionHasNoErrors();

            $form->refresh();
            $this->assertSame($before, $form->only(array_keys($before)), $form->key);
            $this->assertEquals($this->sorted($fields), $this->sorted($form->fields), $form->key);
        }
    }

    public function test_the_default_forms_are_not_installed_again_over_an_edited_one(): void
    {
        $contact = ContactForm::firstWhere('key', 'contact');
        $contact->update(['name' => 'Renamed in the admin']);

        $this->assertSame(0, FormDefaults::install());

        $this->assertSame('Renamed in the admin', $contact->fresh()->name);
        $this->assertSame(3, ContactForm::count());
    }

    public function test_the_empty_boxes_are_stored_as_nothing_and_the_button_text_falls_back_to_submit(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/forms', $this->form(['submit_label' => '', 'success_message' => '', 'notify_email' => '']))->assertSessionHasNoErrors();

        $form = ContactForm::firstWhere('key', 'newsletter');
        $this->assertSame('Submit', $form->submit_label);
        $this->assertNull($form->success_message);
        $this->assertNull($form->notify_email);
        $this->getJson('/api/v1/forms/newsletter')->assertJsonPath('success_message', 'Thank you. We will be in touch shortly.');
    }

    public function test_a_form_can_be_deleted_one_by_one_and_in_bulk_and_the_submissions_stay(): void
    {
        $this->signInAs('Admin');
        $contact = ContactForm::firstWhere('key', 'contact');
        FormSubmission::create(['form_id' => $contact->id, 'form_key' => 'contact', 'payload' => ['name' => 'A']]);

        $this->get("/admin/forms/{$contact->id}/edit")->assertSee('data-confirm-title="Delete form?"', false);
        $this->delete("/admin/forms/{$contact->id}")->assertRedirect('/admin/forms');
        $this->assertNull(ContactForm::firstWhere('key', 'contact'));
        $this->assertNull(FormSubmission::first()->form_id); // the raw copy of what was sent is kept
        $this->get('/admin/forms')->assertSee('Form deleted.');

        $this->post('/admin/forms/bulk-delete', ['ids' => ContactForm::pluck('id')->all()])->assertRedirect('/admin/forms');
        $this->assertSame(0, ContactForm::count());
        $this->get('/admin/forms')->assertSee('2 forms deleted.');
    }

    public function test_the_active_switch_hides_the_form_from_the_website(): void
    {
        $this->signInAs('Admin');
        $form = ContactForm::firstWhere('key', 'clients');

        $this->postJson("/admin/forms/{$form->id}/toggle", ['field' => 'is_active', 'value' => 0])
            ->assertOk()->assertJson(['ok' => true, 'state' => false, 'reload' => false, 'toast' => ['title' => 'Form saved.']]);

        $this->assertFalse($form->fresh()->is_active);
        $this->getJson('/api/v1/forms/clients')->assertNotFound();

        $this->postJson("/admin/forms/{$form->id}/toggle", ['field' => 'is_active', 'value' => 1])->assertOk();
        $this->getJson('/api/v1/forms/clients')->assertOk();
        $this->postJson("/admin/forms/{$form->id}/toggle", ['field' => 'name', 'value' => 1])->assertForbidden(); // only the switch
    }

    // ---- validation ---------------------------------------------------------------------------------------------

    public function test_the_settings_of_a_form_are_validated(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/forms', ['fields' => []])->assertSessionHasErrors(['name', 'key', 'lead_type', 'style', 'fields']);
        $this->post('/admin/forms', $this->form(['key' => 'contact']))->assertSessionHasErrors('key'); // taken
        $this->post('/admin/forms', $this->form(['key' => 'has space']))->assertSessionHasErrors('key');
        $this->post('/admin/forms', $this->form(['key' => str_repeat('k', 61)]))->assertSessionHasErrors('key');
        $this->post('/admin/forms', $this->form(['name' => str_repeat('n', 121)]))->assertSessionHasErrors('name');
        $this->post('/admin/forms', $this->form(['lead_type' => 'career']))->assertSessionHasErrors('lead_type'); // only contact, client, landowner
        $this->post('/admin/forms', $this->form(['style' => 'round']))->assertSessionHasErrors('style');
        $this->post('/admin/forms', $this->form(['submit_label' => str_repeat('s', 61)]))->assertSessionHasErrors('submit_label');
        $this->post('/admin/forms', $this->form(['notify_email' => 'not-an-email']))->assertSessionHasErrors('notify_email');
        $this->assertSame(3, ContactForm::count());

        // a form keeps its own key on save
        $contact = ContactForm::firstWhere('key', 'contact');
        $this->put("/admin/forms/{$contact->id}", $this->shown($contact))->assertSessionHasNoErrors();
    }

    public function test_at_least_one_field_is_needed_and_each_field_is_checked(): void
    {
        $this->signInAs('Admin');
        $field = fn (array $o = []) => $o + ['label' => 'Email', 'key' => 'email', 'type' => 'email', 'maps_to' => 'email', 'column' => 'left'];

        $this->post('/admin/forms', $this->form(['fields' => []]))->assertSessionHasErrors('fields');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['label' => ''])]]))->assertSessionHasErrors('fields.i0.label');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['label' => str_repeat('l', 81)])]]))->assertSessionHasErrors('fields.i0.label');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['key' => ''])]]))->assertSessionHasErrors('fields.i0.key');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['key' => 'has space'])]]))->assertSessionHasErrors('fields.i0.key');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['key' => str_repeat('k', 41)])]]))->assertSessionHasErrors('fields.i0.key');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['type' => 'number'])]]))->assertSessionHasErrors('fields.i0.type');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['maps_to' => 'password'])]]))->assertSessionHasErrors('fields.i0.maps_to');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['column' => 'middle'])]]))->assertSessionHasErrors('fields.i0.column');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['placeholder' => str_repeat('p', 121)])]]))->assertSessionHasErrors('fields.i0.placeholder');
        $this->post('/admin/forms', $this->form(['fields' => ['i0' => $field(['hint' => str_repeat('h', 121)])]]))->assertSessionHasErrors('fields.i0.hint');
        $this->assertSame(3, ContactForm::count());
    }

    public function test_two_fields_cannot_share_a_short_name(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/forms', $this->form(['fields' => [
            'i0' => ['label' => 'Email', 'key' => 'email', 'type' => 'email', 'maps_to' => 'email', 'column' => 'left'],
            'i1' => ['label' => 'Second email', 'key' => 'email', 'type' => 'email', 'maps_to' => '', 'column' => 'left'],
        ]]))->assertSessionHasErrors(['fields.i1.key']);

        $this->assertSame(3, ContactForm::count());
    }

    // ---- who may open it -----------------------------------------------------------------------------------------

    #[DataProvider('formRoles')]
    public function test_the_content_roles_and_sales_managers_edit_forms(string $role): void
    {
        $this->signInAs($role);
        $form = ContactForm::firstWhere('key', 'contact');

        $this->get('/admin/forms')->assertOk();
        $this->get('/admin/forms/create')->assertOk();
        $this->get("/admin/forms/{$form->id}/edit")->assertOk();
        $this->post('/admin/forms', $this->form())->assertRedirect('/admin/forms');
        $this->assertNotNull(ContactForm::firstWhere('key', 'newsletter'));
    }

    #[DataProvider('otherRoles')]
    public function test_a_sales_agent_is_sent_back_to_the_dashboard(string $role): void
    {
        $this->signInAs($role);
        $form = ContactForm::firstWhere('key', 'contact');

        $this->get('/admin/forms')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/forms/create')->assertRedirect(route('admin.dashboard'));
        $this->get("/admin/forms/{$form->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/forms', $this->form())->assertForbidden();
        $this->put("/admin/forms/{$form->id}", $this->shown($form))->assertForbidden();
        $this->delete("/admin/forms/{$form->id}")->assertForbidden();
        $this->postJson("/admin/forms/{$form->id}/toggle", ['field' => 'is_active', 'value' => 0])->assertForbidden();
        $this->assertNull(ContactForm::firstWhere('key', 'newsletter'));
        $this->assertNotNull(ContactForm::find($form->id));
    }

    public function test_guests_go_to_the_login_page(): void
    {
        $this->get('/admin/forms')->assertRedirect(route('admin.login'));
    }

    public static function formRoles(): array
    {
        return ['Super Admin' => ['Super Admin'], 'Admin' => ['Admin'], 'Content Editor' => ['Content Editor'], 'Sales Manager' => ['Sales Manager']];
    }

    public static function otherRoles(): array
    {
        return ['Sales Agent' => ['Sales Agent']];
    }
}
