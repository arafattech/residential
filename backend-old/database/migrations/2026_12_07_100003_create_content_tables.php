<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('slug');
            $t->string('path')->unique();
            $t->string('type', 40)->default('basic');
            $t->string('title');
            $t->json('blocks')->nullable();
            $t->json('data')->nullable();
            $t->string('seo_title')->nullable();
            $t->text('seo_description')->nullable();
            $t->json('og_image')->nullable();
            $t->boolean('is_published')->default(true);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });
        Schema::create('team_members', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('slug')->unique();
            $t->string('name');
            $t->string('designation')->nullable();
            $t->string('group')->default('board'); // board | senior
            $t->json('image')->nullable();
            $t->longText('bio')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_published')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('news_posts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('slug')->unique();
            $t->string('title', 500);
            $t->string('kind', 20)->default('news'); // news | event | blog
            $t->json('header_image')->nullable();
            $t->longText('body')->nullable();
            $t->json('extras')->nullable();
            $t->string('seo_title')->nullable();
            $t->text('seo_description')->nullable();
            $t->json('og_image')->nullable();
            $t->boolean('is_published')->default(true);
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('job_departments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('job_types', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('jobs_listings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('slug')->unique();
            $t->string('position');
            $t->string('location')->nullable();
            $t->foreignId('department_id')->nullable()->constrained('job_departments')->nullOnDelete();
            $t->foreignId('job_type_id')->nullable()->constrained('job_types')->nullOnDelete();
            $t->string('level')->nullable();
            $t->date('deadline')->nullable();
            $t->longText('description')->nullable();
            $t->boolean('is_open')->default(true);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs_listings');
        Schema::dropIfExists('job_types');
        Schema::dropIfExists('job_departments');
        Schema::dropIfExists('news_posts');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('pages');
    }
};
