<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('slug')->unique();
            $t->string('name');
            $t->string('layout', 20)->default('residential');      // residential | platinum | commercial (page layout)
            $t->string('project_type', 20)->default('residential'); // residential | commercial (filter)
            $t->foreignId('status_id')->nullable()->constrained('project_statuses')->nullOnDelete();
            $t->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->string('address')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->string('land_orientation')->nullable();
            $t->string('land_area')->nullable();
            $t->string('orientation')->nullable();
            $t->string('front_road')->nullable();
            $t->string('number_of_stories')->nullable();
            $t->unsignedInteger('number_of_basements')->nullable();
            $t->unsignedInteger('number_of_car_parking')->nullable();
            $t->string('floor_area')->nullable();
            $t->string('architect')->nullable();
            $t->string('structural_consultant')->nullable();
            $t->string('mep_consultant')->nullable();
            $t->longText('description')->nullable();
            $t->json('thumbnail')->nullable();
            $t->json('og_image')->nullable();
            $t->string('microsite_link')->nullable();
            $t->boolean('sold_out')->default(false);
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_published')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->json('sections')->nullable();
            $t->string('seo_title')->nullable();
            $t->text('seo_description')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->index(['status_id', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
