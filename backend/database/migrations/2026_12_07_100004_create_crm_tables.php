<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('type', 30)->default('contact'); // client | landowner | contact | project_inquiry | career
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 50)->nullable();
            $t->text('message')->nullable();
            $t->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $t->string('land_address')->nullable();
            $t->string('land_size')->nullable();
            $t->string('source', 30)->default('website');
            $t->string('status', 30)->default('new'); // new|contacted|site_visit|negotiation|won|lost
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('budget')->nullable();
            $t->string('preferred_unit_size')->nullable();
            $t->json('utm')->nullable();
            $t->string('page_url', 500)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['type', 'status']);
        });
        Schema::create('lead_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 30)->default('note'); // note|call|email|visit|status_change
            $t->text('body')->nullable();
            $t->timestamps();
        });
        Schema::create('lead_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->timestamp('due_at')->nullable();
            $t->timestamp('done_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_tasks');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('leads');
    }
};
