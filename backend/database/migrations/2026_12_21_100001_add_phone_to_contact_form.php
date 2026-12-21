<?php

use App\Models\ContactForm;
use Illuminate\Database\Migrations\Migration;

/**
 * The Contact Us form (Admin > Forms) started with only Name, Email and Message, so a lead from it had no phone number to call.
 * This adds a "Phone Number" field right after Email, to a form that already exists. It leaves the form alone if it is missing
 * (a new install gets the field from App\Support\FormDefaults) or already has a field that fills the lead's phone, however the
 * admin named it. Saving through the model also tells the website to refresh its copy of the form.
 */
return new class extends Migration
{
    public function up(): void
    {
        $form = ContactForm::where('key', 'contact')->first();
        if (! $form) {
            return;
        }

        $fields = array_values($form->fields ?? []);
        foreach ($fields as $f) {
            if (($f['key'] ?? '') === 'phone' || ($f['maps_to'] ?? '') === 'phone') {
                return;
            }
        }

        $phone = ['key' => 'phone', 'label' => 'Phone Number', 'type' => 'tel', 'required' => true, 'maps_to' => 'phone', 'placeholder' => '', 'hint' => '', 'column' => 'left'];
        $after = collect($fields)->search(fn ($f) => ($f['key'] ?? '') === 'email');
        array_splice($fields, $after === false ? count($fields) : $after + 1, 0, [$phone]);

        $form->fields = $fields;
        $form->save();
    }

    /** The field stays: leads already hold phone numbers that came through it. */
    public function down(): void {}
};
