<?php

namespace Tests\Feature;

use App\Models\ContactForm;
use App\Support\FormDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The migration that gives an existing Contact Us form a phone number field. */
class AddPhoneToContactFormTest extends TestCase
{
    use RefreshDatabase;

    private function migrate(): void
    {
        (require base_path('database/migrations/2026_12_21_100001_add_phone_to_contact_form.php'))->up();
    }

    /** the form as it was installed before the phone field existed */
    private function oldContactForm(array $fields = null): ContactForm
    {
        $f = fn ($key, $label, $type, $maps) => ['key' => $key, 'label' => $label, 'type' => $type, 'required' => true, 'maps_to' => $maps, 'placeholder' => '', 'hint' => '', 'column' => 'left'];

        return ContactForm::create([
            'key' => 'contact', 'name' => 'Contact Us', 'lead_type' => 'contact', 'style' => 'underline', 'submit_label' => 'Submit',
            'fields' => $fields ?? [$f('name', 'Name', 'text', 'name'), $f('email', 'Email', 'email', 'email'), $f('message', 'Message', 'textarea', 'message')],
        ]);
    }

    public function test_a_new_install_gets_the_phone_field_from_the_defaults(): void
    {
        FormDefaults::install();

        $this->assertSame(['name', 'email', 'phone', 'message'], collect(ContactForm::where('key', 'contact')->value('fields'))->pluck('key')->all());
    }

    public function test_an_existing_form_gets_the_field_right_after_email_and_the_lead_keeps_the_number(): void
    {
        $this->oldContactForm();
        $this->migrate();

        $fields = collect(ContactForm::where('key', 'contact')->value('fields'));
        $this->assertSame(['name', 'email', 'phone', 'message'], $fields->pluck('key')->all());
        $this->assertSame(['tel', 'phone', true], [$fields[2]['type'], $fields[2]['maps_to'], $fields[2]['required']]);

        $this->postJson('/api/v1/forms/contact/submit', ['name' => 'Rafi', 'email' => 'r@example.com', 'message' => 'Hi'])
            ->assertStatus(422)->assertJsonValidationErrors(['phone']);
        $this->postJson('/api/v1/forms/contact/submit', ['name' => 'Rafi', 'email' => 'r@example.com', 'phone' => '01700000000', 'message' => 'Hi'])->assertCreated();
        $this->assertSame('01700000000', \App\Models\Lead::value('phone'));
    }

    public function test_running_it_again_or_on_a_form_that_already_collects_a_phone_changes_nothing(): void
    {
        $this->oldContactForm();
        $this->migrate();
        $this->migrate();
        $this->assertCount(4, ContactForm::where('key', 'contact')->value('fields'));

        // an admin who already added a phone field under another name keeps exactly what they made
        ContactForm::where('key', 'contact')->delete();
        $mine = [['key' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'maps_to' => 'name', 'placeholder' => '', 'hint' => '', 'column' => 'left'],
            ['key' => 'mobile', 'label' => 'Mobile', 'type' => 'tel', 'required' => false, 'maps_to' => 'phone', 'placeholder' => '', 'hint' => '', 'column' => 'left']];
        $this->oldContactForm($mine);
        $this->migrate();
        $this->assertSame($mine, ContactForm::where('key', 'contact')->value('fields'));
    }

    public function test_without_a_contact_form_nothing_happens(): void
    {
        $this->migrate();

        $this->assertSame(0, ContactForm::count());
    }
}
