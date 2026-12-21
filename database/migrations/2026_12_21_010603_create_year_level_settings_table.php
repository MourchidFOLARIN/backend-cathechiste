<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('year_level_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catechesis_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_id')->constrained()->cascadeOnDelete();
            $table->decimal('min_average', 5, 2);
            $table->decimal('min_attendance_rate', 5, 2);
            $table->decimal('session_weight', 5, 2);
            $table->decimal('mass_weight', 5, 2);
            $table->decimal('default_coefficient', 5, 2);
            $table->timestamps();

            $table->unique(['catechesis_year_id', 'level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('year_level_settings');
    }
};
