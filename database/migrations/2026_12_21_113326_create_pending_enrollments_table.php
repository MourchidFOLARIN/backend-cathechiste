<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catechumen_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('source_year_id')->constrained('catechesis_years')->restrictOnDelete();
            $table->foreignId('target_year_id')->nullable()->constrained('catechesis_years')->nullOnDelete();
            $table->foreignId('target_level_id')->constrained('levels')->restrictOnDelete();
            $table->foreignId('preferred_site_id')->constrained('sites')->restrictOnDelete();
            $table->string('kind');
            $table->string('status')->default('pending');
            $table->foreignId('applied_enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $table->timestamps();

            $table->unique(['catechumen_id', 'source_year_id']);
            $table->index(['status', 'target_level_id', 'preferred_site_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_enrollments');
    }
};
