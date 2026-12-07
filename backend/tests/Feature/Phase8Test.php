<?php

namespace Tests\Feature;

use App\Filament\Resources\Forms\Pages\CreateForm;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Models\ContactForm;
use App\Models\FormSubmission;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class Phase8Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('Super Admin');
        $this->actingAs($u);

        return $u;
    }

    public function test_form_definition_is_public(): void
    {
        $this->getJson('/api/v1/forms/landowners')->assertOk()
            ->assertJsonPath('style', 'box')
            ->assertJsonPath('fields.0.key', 'land_address')
            ->assertJsonMissingPath('notify_email');
        $this->getJson('/api/v1/forms/nope')->assertNotFound();
        ContactForm::where('key', 'clients')->update(['is_active' => false]);
        $this->getJson('/api/v1/forms/clients')->assertNotFound();
    }

    public function test_each_form_creates_a_lead_with_the_right_type(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/forms/contact/submit', ['name' => 'Ann', 'email' => 'ann@example.com', 'message' => 'Hello'])
            ->assertCreated()->assertJsonPath('ok', true);
        $this->postJson('/api/v1/forms/clients/submit', ['name' => 'Bob', 'phone' => '01711111111'])
            ->assertCreated();
        $this->postJson('/api/v1/forms/landowners/submit', ['land_address' => 'Plot 4, Gulshan', 'land_size' => '10', 'name' => 'Cy', 'email' => 'cy@example.com', 'phone' => '01722222222'])
            ->assertCreated();

        $this->assertSame('contact', Lead::where('name', 'Ann')->value('type'));
        $this->assertSame('client', Lead::where('name', 'Bob')->value('type'));
        $land = Lead::where('name', 'Cy')->first();
        $this->assertSame('landowner', $land->type);
        $this->assertSame('Plot 4, Gulshan', $land->land_address);
        $this->assertSame('10', $land->land_size);
        $this->assertSame(3, FormSubmission::count());
    }

    public function test_required_fields_and_formats_are_validated(): void
    {
        $this->postJson('/api/v1/forms/contact/submit', [])->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'message']);
        $this->postJson('/api/v1/forms/contact/submit', ['name' => 'A', 'email' => 'not-an-email', 'message' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['email']);
        $this->postJson('/api/v1/forms/clients/submit', ['name' => 'A', 'phone' => 'abc'])->assertStatus(422)->assertJsonValidationErrors(['phone']);
        $this->assertSame(0, Lead::count());
    }

    public function test_honeypot_pretends_success_but_saves_nothing(): void
    {
        $this->postJson('/api/v1/forms/contact/submit', ['name' => 'Bot', 'email' => 'b@example.com', 'message' => 'x', 'website' => 'http://spam'])->assertSuccessful();
        $this->assertSame(0, Lead::count());
    }

    public function test_sixth_quick_submit_is_throttled(): void
    {
        $codes = [];
        for ($i = 0; $i < 6; $i++) {
            $codes[] = $this->postJson('/api/v1/forms/clients/submit', ['name' => 'T', 'phone' => '01700000000'])->status();
        }
        $this->assertSame([201, 201, 201, 201, 201, 429], $codes);
    }

    public function test_turnstile_is_checked_only_when_configured(): void
    {
        config(['services.turnstile.secret' => 'secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);
        $this->postJson('/api/v1/forms/clients/submit', ['name' => 'A', 'phone' => '01700000000', 'captcha' => 'bad'])
            ->assertStatus(422)->assertJsonValidationErrors(['captcha']);

        $this->postJson('/api/v1/forms/clients/submit', ['name' => 'A', 'phone' => '01700000000', 'captcha' => 'ok'])->assertCreated();
    }

    public function test_unmapped_answers_are_added_to_the_lead_message(): void
    {
        $f = ContactForm::where('key', 'clients')->first();
        $fields = $f->fields;
        $fields[] = ['key' => 'budget_range', 'label' => 'Budget', 'type' => 'text', 'required' => false, 'maps_to' => '', 'column' => 'left'];
        $f->update(['fields' => $fields]);

        $this->postJson('/api/v1/forms/clients/submit', ['name' => 'A', 'phone' => '01700000000', 'budget_range' => '2 crore'])->assertCreated();
        $this->assertStringContainsString('2 crore', Lead::first()->message);
    }

    public function test_admin_can_add_a_field_and_it_reaches_the_api(): void
    {
        $this->admin();
        $form = ContactForm::where('key', 'clients')->first();
        $fields = $form->fields;
        $fields[] = ['label' => 'Preferred area', 'key' => 'preferred_area', 'type' => 'text', 'maps_to' => '', 'required' => false, 'column' => 'left', 'placeholder' => '', 'hint' => ''];

        Livewire::test(EditForm::class, ['record' => $form->getKey()])
            ->fillForm(['fields' => $fields])->call('save')->assertHasNoFormErrors();

        $keys = collect($this->getJson('/api/v1/forms/clients')->json('fields'))->pluck('key');
        $this->assertTrue($keys->contains('preferred_area'));
    }

    public function test_admin_can_create_a_form(): void
    {
        $this->admin();
        Livewire::test(CreateForm::class)->fillForm([
            'name' => 'Newsletter', 'key' => 'newsletter', 'lead_type' => 'contact', 'style' => 'underline', 'submit_label' => 'Join', 'is_active' => true,
            'fields' => [['label' => 'Email', 'key' => 'email', 'type' => 'email', 'maps_to' => 'email', 'required' => true, 'column' => 'left']],
        ])->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('forms', ['key' => 'newsletter']);
    }

    public function test_sales_can_see_leads_but_forms_need_a_content_role(): void
    {
        $u = User::factory()->create();
        $u->assignRole('Sales Agent');
        $this->actingAs($u);
        $this->get('/admin/forms')->assertRedirect('/admin');
    }
}
