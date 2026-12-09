<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactForm extends Model
{
    protected $table = 'forms';

    protected $guarded = [];

    public const LEAD_FIELDS = ['name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'message' => 'Message', 'land_address' => 'Land address', 'land_size' => 'Land size'];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Frontend::revalidate(['forms']));
        static::deleted(fn () => \App\Support\Frontend::revalidate(['forms']));
    }

    protected function casts(): array
    {
        return ['fields' => 'array', 'is_active' => 'boolean'];
    }
}
