<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Icon extends Model
{
    protected $table = 'icons';

    protected $guarded = [];

    /** Icons are inlined into pages, so drop scripts and event handlers from pasted SVG. */
    public function setSvgAttribute(?string $value): void
    {
        if ($value !== null) {
            $value = preg_replace('#<script\b.*?</script>#is', '', $value);
            $value = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $value);
            $value = preg_replace('/(href|xlink:href)\s*=\s*("\s*javascript:[^"]*"|\'\s*javascript:[^\']*\')/i', '', $value);
        }
        $this->attributes['svg'] = $value;
    }
}
