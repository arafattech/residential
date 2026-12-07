<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Slide extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function slider(): BelongsTo
    {
        return $this->belongsTo(Slider::class);
    }
}
