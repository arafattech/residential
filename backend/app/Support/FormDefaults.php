<?php

namespace App\Support;

use App\Models\ContactForm;

/** The three forms of the reference site. Installed once; after that they are edited in the admin. */
class FormDefaults
{
    public static function install(): int
    {
        $n = 0;
        foreach (self::definitions() as $key => $def) {
            if (ContactForm::where('key', $key)->exists()) {
                continue;
            }
            ContactForm::create(['key' => $key] + $def);
            $n++;
        }

        return $n;
    }

    private static function field(string $key, string $label, string $type, bool $required, string $maps, array $more = []): array
    {
        return $more + ['key' => $key, 'label' => $label, 'type' => $type, 'required' => $required, 'maps_to' => $maps, 'placeholder' => '', 'hint' => '', 'column' => 'left'];
    }

    private static function definitions(): array
    {
        return [
            'contact' => [
                'name' => 'Contact Us: Get in touch', 'lead_type' => 'contact', 'style' => 'underline', 'submit_label' => 'Submit',
                'success_message' => 'Thank you for getting in touch. Our team will reply soon.',
                'fields' => [
                    self::field('name', 'Name', 'text', true, 'name'),
                    self::field('email', 'Email', 'email', true, 'email'),
                    self::field('phone', 'Contact Number', 'tel', false, 'phone'),
                    self::field('message', 'Message', 'textarea', true, 'message'),
                ],
            ],
            'landowners' => [
                'name' => 'Landowners: Let\'s connect', 'lead_type' => 'landowner', 'style' => 'box', 'submit_label' => 'Submit',
                'success_message' => 'Thank you. Our land team will review your details and contact you.',
                'fields' => [
                    self::field('land_address', 'Land Address', 'text', true, 'land_address', ['hint' => 'Full Address of the land', 'column' => 'left']),
                    self::field('land_size', 'Land Size', 'text', true, 'land_size', ['hint' => 'In katha (Rounded)', 'column' => 'left']),
                    self::field('name', 'Name', 'text', true, 'name', ['column' => 'right']),
                    self::field('email', 'Email', 'email', true, 'email', ['column' => 'right']),
                    self::field('phone', 'Contact Number', 'tel', true, 'phone', ['column' => 'right']),
                    self::field('message', 'Message', 'textarea', false, 'message', ['column' => 'left']),
                ],
            ],
            'clients' => [
                'name' => 'Clients: Let\'s connect', 'lead_type' => 'client', 'style' => 'box', 'submit_label' => 'Submit',
                'success_message' => 'Thank you. Our sales team will contact you shortly.',
                'fields' => [
                    self::field('name', 'Name', 'text', true, 'name', ['column' => 'left']),
                    self::field('email', 'Email', 'email', false, 'email', ['column' => 'left']),
                    self::field('phone', 'Contact Number', 'tel', true, 'phone', ['column' => 'left']),
                    self::field('message', 'Message', 'textarea', false, 'message', ['column' => 'right', 'placeholder' => 'Your Message Here']),
                ],
            ],
        ];
    }
}
