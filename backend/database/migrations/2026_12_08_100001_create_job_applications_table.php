<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('job_listing_id')->nullable()->constrained('jobs_listings')->nullOnDelete();
            $t->string('job_title')->nullable(); // kept even if the job is deleted later
            $t->string('name');
            $t->string('email');
            $t->string('phone', 40)->nullable();
            $t->text('message')->nullable();
            $t->string('cv_path');
            $t->string('cv_name')->nullable();
            $t->string('status', 20)->default('new'); // new | shortlisted | interview | rejected | hired
            $t->unsignedBigInteger('lead_id')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
