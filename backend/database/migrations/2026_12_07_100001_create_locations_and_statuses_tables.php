<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('project_statuses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('media_assets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wagtail_id')->nullable()->unique();
            $t->string('title')->nullable();
            $t->string('alt')->nullable();
            $t->string('path')->nullable();
            $t->string('source_url', 500)->nullable();
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->unsignedBigInteger('bytes')->nullable();
            $t->timestamps();
        });
        Schema::create('icons', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->string('label')->nullable();
            $t->longText('svg')->nullable();
            $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('group')->default('general')->index();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('icons');
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('project_statuses');
        Schema::dropIfExists('locations');
    }
};
