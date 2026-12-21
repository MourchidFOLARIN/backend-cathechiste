<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('catechesis_year_id')->constrained()->restrictOnDelete();
            $table->decimal('weighted_average', 5, 2)->nullable();
            $table->decimal('attendance_rate', 5, 2)->nullable();
            $table->decimal('session_rate', 5, 2)->nullable();
            $table->decimal('mass_rate', 5, 2)->nullable();
            $table->string('decision_automatique');
            $table->json('detail');
            $table->boolean('is_official')->default(false);
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->index(['catechesis_year_id', 'is_official']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_results');
    }
};
