<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The separate list of sliders (Website > Sliders) was never read by the website: every slider on the site is a section
 * of a page, a project or a news post. The list, its API and its two tables are gone. down() puts the tables back empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('slides');
        Schema::dropIfExists('sliders');
    }

    public function down(): void
    {
        Schema::create('sliders', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('key')->unique();
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('slides', function (Blueprint $t) {
            $t->id();
            $t->foreignId('slider_id')->constrained()->cascadeOnDelete();
            $t->string('title')->nullable();
            $t->string('subtitle')->nullable();
            $t->text('body')->nullable();
            $t->string('image')->nullable();
            $t->string('image_alt')->nullable();
            $t->string('link_label')->nullable();
            $t->string('link_url')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
    }
};
