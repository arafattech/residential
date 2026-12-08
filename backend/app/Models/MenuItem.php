<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\Frontend;

class MenuItem extends Model
{
    protected $guarded = [];

    protected $casts = ['open_in_new_tab' => 'boolean', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        $flush = fn () => Frontend::layoutChanged();
        static::saved($flush);
        static::deleted($flush);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }
}
