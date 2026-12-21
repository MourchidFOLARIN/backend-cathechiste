<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('catechesis_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('catechesis_class_id')->nullable()->constrained('catechesis_classes')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'catechesis_year_id', 'is_active']);
            $table->index(['catechesis_class_id', 'is_active']);
            $table->index(['site_id', 'catechesis_year_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
