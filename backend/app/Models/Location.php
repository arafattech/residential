<?php

namespace App\Models;

use App\Support\Frontend;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $table = 'locations';

    protected $guarded = [];

    protected static function booted(): void
    {
        // location names show in the project filters, on project pages and on /projects/location/{slug}
        $changed = fn () => Frontend::revalidate(['projects']);
        static::saved($changed);
        static::deleted($changed);
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }
}
