<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Website forms defined in the admin (fields are a JSON list so they can be added, removed and reordered).
        Schema::create('forms', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->string('name');
            $t->string('lead_type', 30)->default('contact'); // contact | client | landowner
            $t->string('style', 20)->default('underline'); // underline | box
            $t->string('submit_label', 60)->default('Submit');
            $t->text('success_message')->nullable();
            $t->string('notify_email')->nullable(); // empty = the contact email in Site Settings
            $t->json('fields');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        // Raw copy of everything sent, even fields that have no column in the lead.
        Schema::create('form_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('form_id')->nullable()->constrained('forms')->nullOnDelete();
            $t->string('form_key', 60)->index();
            $t->json('payload');
            $t->unsignedBigInteger('lead_id')->nullable()->index();
            $t->string('page_url', 500)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('forms');
    }
};
