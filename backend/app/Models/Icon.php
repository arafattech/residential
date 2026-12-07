<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Icon extends Model
{
    protected $table = 'icons';

    protected $guarded = [];

    /** Icons are inlined into pages, so drop scripts and event handlers from pasted or uploaded SVG. */
    public static function clean(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value); // BOM
        $value = preg_replace('#<\?xml.*?\?>|<!DOCTYPE.*?>|<!--.*?-->#is', '', $value);
        $value = preg_replace('#<script\b.*?</script>#is', '', $value);
        $value = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $value);
        $value = preg_replace('/(href|xlink:href)\s*=\s*("\s*javascript:[^"]*"|\'\s*javascript:[^\']*\')/i', '', $value);

        return trim($value);
    }

    public function setSvgAttribute(?string $value): void
    {
        $this->attributes['svg'] = self::clean($value);
    }
}
