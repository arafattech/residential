<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 50)->nullable();
            $t->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->foreignId('converted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('lead_tasks', function (Blueprint $t) {
            $t->timestamp('reminded_at')->nullable()->after('done_at');
            $t->index(['done_at', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::table('lead_tasks', fn (Blueprint $t) => $t->dropColumn('reminded_at'));
        Schema::dropIfExists('customers');
    }
};
