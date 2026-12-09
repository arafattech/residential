<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Blog posts and news can share a slug; lookups use (kind group, slug).
    public function up(): void
    {
        Schema::table('news_posts', function (Blueprint $t) {
            $t->dropUnique('news_posts_slug_unique');
            $t->index(['kind', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $t) {
            $t->dropIndex(['kind', 'slug']);
            $t->unique('slug');
        });
    }
};
