<?php

namespace App\Models\Concerns;

use App\Models\Redirect;

/** When the slug of a published record changes, add a 301 from the old public address. */
trait RemembersSlug
{
    /** Public address prefix, e.g. /projects */
    abstract public static function publicPrefix(): string;

    public static function bootRemembersSlug(): void
    {
        static::updated(function ($model) {
            if ($model->wasChanged('slug')) {
                $old = $model->getOriginal('slug');
                if (filled($old) && filled($model->slug)) {
                    Redirect::remember(static::publicPrefix().'/'.$old, static::publicPrefix().'/'.$model->slug);
                }
            }
        });
    }
}
